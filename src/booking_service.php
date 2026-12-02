<?php
declare(strict_types=1);

/** Ошибка бизнес-логики: сообщение безопасно показывать пользователю. */
class BookingException extends RuntimeException
{
    public function __construct(string $message, private int $httpCode = 422)
    {
        parent::__construct($message);
    }
    public function httpCode(): int { return $this->httpCode; }
}

function generate_booking_code(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = 'BT';
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
    } while (q_val('SELECT 1 FROM bookings WHERE code = :c', ['c' => $code]));
    return $code;
}

/**
 * Оформляет заказ в одной транзакции.
 * События с выбором мест: передаются id мест ($seatIds), а количество по типам билетов считается из них.
 * События без мест: передаются количества по типам билетов ($qty: ticket_type_id => количество).
 * Строки ticket_types и выбранные места блокируются FOR UPDATE — два покупателя не смогут занять одно место
 * или купить последний билет одновременно.
 *
 * @param array<int,int> $qty
 * @param int[] $seatIds
 * @return int id созданного заказа
 */
function create_booking(int $userId, int $eventId, array $qty, string $phone, string $method, array $seatIds = []): int
{
    $phoneN = normalize_phone($phone);
    if ($phoneN === null) { throw new BookingException('Укажите телефон в формате +7 700 123 45 67.'); }
    if (!in_array($method, ['card', 'kaspi', 'cash'], true)) { throw new BookingException('Выберите способ оплаты.'); }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $ev = q_one('SELECT id, title, status, seat_rows, (starts_at <= LOCALTIMESTAMP) AS is_past FROM events WHERE id = :id FOR SHARE', ['id' => $eventId]);
        if (!$ev || $ev['status'] !== 'published') { throw new BookingException('Событие не найдено или снято с продажи.', 404); }
        if ($ev['is_past']) { throw new BookingException('Событие уже прошло — продажа билетов закрыта.'); }

        $clean = [];            // ticket_type_id => количество
        $seatRows = [];         // выбранные места (для привязки к заказу)
        if ($ev['seat_rows'] !== null) {
            // ---- событие с выбором мест ----
            $ids = [];
            foreach ($seatIds as $sid) {
                if (filter_var($sid, FILTER_VALIDATE_INT) === false || (int)$sid <= 0) { throw new BookingException('Некорректное место.'); }
                $ids[(int)$sid] = (int)$sid;
            }
            $ids = array_values($ids);
            if (count($ids) < 1) { throw new BookingException('Выберите места на схеме зала.'); }
            if (count($ids) > MAX_TICKETS_PER_ORDER) {
                throw new BookingException('В одном заказе можно выбрать не более ' . MAX_TICKETS_PER_ORDER . ' мест.');
            }
            $ph = implode(',', array_map(fn($i) => ':s' . $i, array_keys($ids)));
            $params = ['ev' => $eventId];
            foreach ($ids as $i => $sid) { $params['s' . $i] = $sid; }
            $seatRows = q_all("SELECT id, ticket_type_id, row_no, seat_no, booking_id FROM event_seats
                               WHERE event_id = :ev AND id IN ($ph) ORDER BY id FOR UPDATE", $params);
            if (count($seatRows) !== count($ids)) { throw new BookingException('Выбрано несуществующее место.'); }
            foreach ($seatRows as $sr) {
                if ($sr['booking_id'] !== null) {
                    throw new BookingException("Место {$sr['seat_no']} в ряду {$sr['row_no']} уже занято. Выберите другое.", 409);
                }
                $clean[(int)$sr['ticket_type_id']] = ($clean[(int)$sr['ticket_type_id']] ?? 0) + 1;
            }
        } else {
            // ---- событие без мест: количество по типам ----
            if ($seatIds) { throw new BookingException('Для этого события места не выбираются.'); }
            foreach ($qty as $typeId => $n) {
                $typeId = (int)$typeId;
                $n = (int)$n;
                if ($n < 0) { throw new BookingException('Количество билетов не может быть отрицательным.'); }
                if ($n > 0) { $clean[$typeId] = $n; }
            }
            $total = array_sum($clean);
            if ($total < 1) { throw new BookingException('Выберите хотя бы один билет.'); }
            if ($total > MAX_TICKETS_PER_ORDER) {
                throw new BookingException('В одном заказе можно купить не более ' . MAX_TICKETS_PER_ORDER . ' билетов.');
            }
        }
        $total = array_sum($clean);

        $ids = array_keys($clean);
        $ph = implode(',', array_map(fn($i) => ':t' . $i, array_keys($ids)));
        $params = ['ev' => $eventId];
        foreach ($ids as $i => $id) { $params['t' . $i] = $id; }
        $types = q_all("SELECT id, name, price, quantity, sold FROM ticket_types
                        WHERE event_id = :ev AND id IN ($ph) ORDER BY id FOR UPDATE", $params);
        if (count($types) !== count($ids)) {
            throw new BookingException('Выбран недоступный тип билета.');
        }

        $already = (int)q_val("SELECT COALESCE(SUM(bi.quantity), 0) FROM booking_items bi
                               JOIN bookings b ON b.id = bi.booking_id
                               WHERE b.user_id = :u AND b.event_id = :e AND b.status = 'confirmed'", ['u' => $userId, 'e' => $eventId]);
        if ($already + $total > MAX_TICKETS_PER_ORDER) {
            throw new BookingException('На одно событие можно купить не более ' . MAX_TICKETS_PER_ORDER . ' билетов на аккаунт (у вас уже ' . $already . ').');
        }

        $sum = 0.0;
        foreach ($types as $t) {
            $want = $clean[(int)$t['id']];
            $left = (int)$t['quantity'] - (int)$t['sold'];
            if ($want > $left) {
                throw new BookingException($left > 0
                    ? "Билетов «{$t['name']}» осталось только $left."
                    : "Билеты «{$t['name']}» закончились.", 409);
            }
            $sum += (float)$t['price'] * $want;
        }

        $bookingId = (int)q_val("INSERT INTO bookings (code, user_id, event_id, status, total, phone)
                                 VALUES (:c, :u, :e, 'confirmed', :t, :p) RETURNING id",
            ['c' => generate_booking_code(), 'u' => $userId, 'e' => $eventId, 't' => $sum, 'p' => $phoneN]);

        foreach ($types as $t) {
            $want = $clean[(int)$t['id']];
            q('UPDATE ticket_types SET sold = sold + :n WHERE id = :id', ['n' => $want, 'id' => (int)$t['id']]);
            q('INSERT INTO booking_items (booking_id, ticket_type_id, quantity, unit_price) VALUES (:b, :t, :n, :p)',
                ['b' => $bookingId, 't' => (int)$t['id'], 'n' => $want, 'p' => $t['price']]);
        }
        foreach ($seatRows as $sr) {      // привязываем места к заказу (они уже заблокированы выше)
            q('UPDATE event_seats SET booking_id = :b WHERE id = :s AND booking_id IS NULL', ['b' => $bookingId, 's' => (int)$sr['id']]);
        }
        q("INSERT INTO payments (booking_id, method, amount, status) VALUES (:b, :m, :a, 'paid')",
            ['b' => $bookingId, 'm' => $method, 'a' => $sum]);

        $pdo->commit();
        return $bookingId;
    } catch (BookingException $e) {
        $pdo->rollBack();
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[eventtix] create_booking failed: ' . $e->getMessage());
        throw new BookingException('Не удалось оформить заказ. Попробуйте ещё раз.', 500);
    }
}

/** Отмена заказа владельцем (или администратором): билеты возвращаются в продажу. */
function cancel_booking(int $bookingId, int $actorId, bool $actorIsAdmin): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $b = q_one("SELECT b.id, b.user_id, b.status,
                           (e.starts_at - LOCALTIMESTAMP) > make_interval(hours => :h) AS before_deadline
                    FROM bookings b JOIN events e ON e.id = b.event_id
                    WHERE b.id = :id FOR UPDATE OF b", ['id' => $bookingId, 'h' => CANCEL_DEADLINE_HOURS]);
        if (!$b) { throw new BookingException('Заказ не найден.', 404); }
        if (!$actorIsAdmin && (int)$b['user_id'] !== $actorId) {
            throw new BookingException('Заказ не найден.', 404);        // не раскрываем чужие заказы
        }
        if ($b['status'] !== 'confirmed') { throw new BookingException('Заказ уже отменён.', 409); }
        if (!$actorIsAdmin && !$b['before_deadline']) {
            throw new BookingException('Отмена возможна не позднее чем за ' . CANCEL_DEADLINE_HOURS . ' ч до начала события.', 422);
        }

        q('UPDATE ticket_types tt SET sold = tt.sold - bi.quantity
           FROM booking_items bi WHERE bi.ticket_type_id = tt.id AND bi.booking_id = :id', ['id' => $bookingId]);
        q('UPDATE event_seats SET booking_id = NULL WHERE booking_id = :id', ['id' => $bookingId]);   // места снова свободны
        q("UPDATE bookings SET status = 'cancelled', cancelled_at = LOCALTIMESTAMP WHERE id = :id", ['id' => $bookingId]);
        q("UPDATE payments SET status = 'refunded' WHERE booking_id = :id", ['id' => $bookingId]);
        $pdo->commit();
    } catch (BookingException $e) {
        $pdo->rollBack();
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[eventtix] cancel_booking failed: ' . $e->getMessage());
        throw new BookingException('Не удалось отменить заказ. Попробуйте позже.', 500);
    }
}
