/* Покупка билетов: выбор мест на схеме зала или количества по типам, расчёт суммы, автообновление занятости. */
(function () {
    'use strict';
    const { $, $$, money, getJSON, toast } = window.EventTix;

    /** Расстановка мест строго по кругу вокруг каждого круглого стола */
    function layoutRoundTables() {
        const rings = $$('.lounge-table-ring');
        if (!rings.length) { return; }

        rings.forEach(function (ring) {
            const seats = $$('.lounge-orbit-seat', ring);
            if (!seats.length) { return; }

            const rect = ring.getBoundingClientRect();
            const size = Math.max(rect.width || 180, 120);
            const cx = size / 2;
            const cy = size / 2;
            const count = seats.length;
            const radius = count <= 4 ? size * 0.30 : (count <= 6 ? size * 0.34 : size * 0.37);

            seats.forEach(function (seat, idx) {
                const angle = ((idx / count) * Math.PI * 2) - (Math.PI / 2);
                const x = cx + Math.cos(angle) * radius;
                const y = cy + Math.sin(angle) * radius;

                seat.style.setProperty('position', 'absolute', 'important');
                seat.style.setProperty('left', x.toFixed(1) + 'px', 'important');
                seat.style.setProperty('top', y.toFixed(1) + 'px', 'important');
                seat.style.setProperty('transform', 'translate(-50%, -50%)', 'important');
                seat.style.setProperty('margin', '0', 'important');
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const box = $('#tickets'), form = $('#booking-form');
        if (!box || !form) { return; }
        const max = parseInt(box.dataset.max, 10) || 10;
        const seatMode = box.dataset.mode === 'seats';
        const lines = $('#summary-lines'), totalEl = $('#total'), err = $('#err-tickets'), status = $('#avail-status');

        /** Отрисовка состава заказа справа: items = [{text, sum, sub}] */
        function renderSummary(items, total) {
            lines.textContent = '';
            if (!items.length) {
                const p = document.createElement('p');
                p.className = 'muted small'; p.id = 'summary-empty';
                p.textContent = seatMode ? 'Места пока не выбраны' : 'Билеты пока не выбраны';
                lines.appendChild(p);
            }
            items.forEach(function (it) {
                const d = document.createElement('div');
                const left = document.createElement('span'), right = document.createElement('span');
                left.textContent = it.text;
                if (it.sub) {
                    const sub = document.createElement('span');
                    sub.className = 'summary-seats'; sub.textContent = it.sub;
                    left.appendChild(sub);
                }
                right.textContent = money(it.sum);
                d.append(left, right);
                lines.appendChild(d);
            });
            totalEl.textContent = money(total);
            if (items.length) { err.hidden = true; }
        }

        /* ------------------------------ выбор мест ------------------------------ */
        function initSeats() {
            const map = $('#seatmap');
            const inputs = () => $$('input[type="checkbox"]', map);
            const chosen = () => inputs().filter(function (i) { return i.checked; });

            function update() {
                const sel = chosen();
                const full = sel.length >= max;
                inputs().forEach(function (i) { if (!i.checked) { i.disabled = full; } });
                const groups = {};
                let total = 0;
                sel.forEach(function (i) {
                    const z = i.dataset.zone, price = parseFloat(i.dataset.price);
                    groups[z] = groups[z] || { n: 0, sum: 0, labels: [] };
                    groups[z].n += 1; groups[z].sum += price;
                    groups[z].labels.push((i.dataset.label || '').replace(', место ', ', м.'));
                    total += price;
                });
                renderSummary(Object.keys(groups).map(function (z) {
                    return { text: z + ' × ' + groups[z].n, sum: groups[z].sum, sub: groups[z].labels.join('; ') };
                }), total);
                layoutRoundTables();
            }

            map.addEventListener('change', function () {
                update();
                if (chosen().length >= max) { toast('Выбрано максимум мест: ' + max, ''); }
            });
            form.addEventListener('submit', function (e) {
                if (!chosen().length) {
                    e.preventDefault();
                    err.textContent = 'Выберите хотя бы одно место на схеме.';
                    err.hidden = false;
                    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });

            async function refresh() {
                if (document.hidden) { return; }
                status.hidden = false;
                try {
                    const r = await getJSON('/api/availability.php?event_id=' + encodeURIComponent(box.dataset.eventId));
                    if (r.is_past) { toast('Событие уже началось — продажа закрыта.', 'error'); return; }
                    let lost = 0;
                    r.taken_seats.forEach(function (id) {
                        const lbl = $('label.seat[data-seat-id="' + id + '"]', map);
                        if (!lbl) { return; }
                        const input = $('input', lbl);
                        if (input.checked) { lost++; }
                        const taken = document.createElement('span');
                        const extraCls = lbl.classList.contains('lounge-orbit-seat')
                            ? ' lounge-orbit-seat'
                            : (lbl.classList.contains('lounge-bar-seat') ? ' lounge-bar-seat' : '');
                        taken.className = 'seat taken' + extraCls;
                        if (lbl.style.left) { taken.style.left = lbl.style.left; }
                        if (lbl.style.top) { taken.style.top = lbl.style.top; }
                        taken.dataset.seatId = id;
                        taken.title = input.dataset.label + ' — занято';
                        const n = document.createElement('span');
                        n.textContent = lbl.textContent.trim();
                        taken.appendChild(n);
                        lbl.replaceWith(taken);
                    });
                    if (r.taken_seats.length) { update(); }
                    if (lost) { toast('Некоторые выбранные места только что заняли — выберите другие.', 'error'); }
                } catch (e) { /* следующая попытка через интервал */ }
                finally { status.hidden = true; layoutRoundTables(); }
            }
            setInterval(refresh, 15000);
            window.addEventListener('resize', layoutRoundTables);
            update();
            requestAnimationFrame(layoutRoundTables);
        }

        /* ------------------------ количество по типам билетов ------------------------ */
        function initQty() {
            const rows = $$('.ticket-row', box);
            const qtyOf = (row) => parseInt($('input', row).value, 10) || 0;
            const sum = () => rows.reduce((s, r) => s + qtyOf(r), 0);

            function clampRow(row) {
                const input = $('input', row);
                const avail = parseInt(row.dataset.available, 10);
                const others = sum() - qtyOf(row);
                const limit = Math.max(0, Math.min(avail, max - others));
                let v = parseInt(input.value, 10);
                if (isNaN(v) || v < 0) { v = 0; }
                if (v > limit) { v = limit; }
                input.value = v;
                input.max = limit;
            }

            function update() {
                rows.forEach(clampRow);
                rows.forEach(clampRow);
                const items = [];
                let total = 0;
                rows.forEach(function (r) {
                    const q = qtyOf(r), price = parseFloat(r.dataset.price);
                    if (q > 0) { items.push({ text: $('strong', r).textContent + ' × ' + q, sum: q * price }); total += q * price; }
                    const avail = parseInt(r.dataset.available, 10);
                    const minus = $('[data-step="-1"]', r), plus = $('[data-step="1"]', r);
                    minus.disabled = avail <= 0 || qtyOf(r) <= 0;
                    plus.disabled = avail <= 0 || qtyOf(r) >= parseInt($('input', r).max, 10);
                    r.classList.toggle('soldout', avail <= 0);
                });
                renderSummary(items, total);
            }

            box.addEventListener('click', function (e) {
                const b = e.target.closest('.qty-btn');
                if (!b || b.disabled) { return; }
                const input = $('input', b.closest('.ticket-row'));
                input.value = (parseInt(input.value, 10) || 0) + parseInt(b.dataset.step, 10);
                update();
            });
            box.addEventListener('input', function (e) { if (e.target.matches('.qty input')) { update(); } });
            box.addEventListener('change', function (e) { if (e.target.matches('.qty input')) { update(); } });

            form.addEventListener('submit', function (e) {
                if (sum() < 1) {
                    e.preventDefault();
                    err.textContent = 'Выберите хотя бы один билет.';
                    err.hidden = false;
                    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });

            async function refresh() {
                if (document.hidden) { return; }
                status.hidden = false;
                try {
                    const r = await getJSON('/api/availability.php?event_id=' + encodeURIComponent(box.dataset.eventId));
                    if (r.is_past) { toast('Событие уже началось — продажа закрыта.', 'error'); return; }
                    let changed = false;
                    r.types.forEach(function (t) {
                        const row = $('.ticket-row[data-type-id="' + t.id + '"]', box);
                        if (!row) { return; }
                        const before = parseInt(row.dataset.available, 10);
                        row.dataset.available = t.available;
                        $('.avail-label', row).textContent = t.available > 0 ? 'Осталось: ' + t.available : 'Билеты закончились';
                        if (t.available < before && qtyOf(row) > t.available) { changed = true; }
                    });
                    update();
                    if (changed) { toast('Наличие билетов изменилось — количество скорректировано.', 'error'); }
                } catch (e) { /* следующая попытка через интервал */ }
                finally { status.hidden = true; }
            }
            setInterval(refresh, 15000);
            update();
        }

        if (seatMode) { initSeats(); } else { initQty(); }
    });
})();