/* Мои билеты: отмена заказа через AJAX с подтверждением. */
(function () {
    'use strict';
    const { confirmDialog, postJSON, toast } = window.EventTix;

    document.addEventListener('click', async function (e) {
        const btn = e.target.closest('[data-cancel]');
        if (!btn) { return; }
        const ok = await confirmDialog('Отменить заказ на «' + btn.dataset.title + '»? Билеты вернутся в продажу.', 'Да, отменить');
        if (!ok) { return; }
        btn.disabled = true;
        btn.textContent = 'Отменяем…';
        try {
            const r = await postJSON('/api/booking_cancel.php', { booking_id: btn.dataset.cancel });
            const card = btn.closest('.booking-card');
            const st = card.querySelector('[data-status]');
            st.textContent = 'Отменён';
            st.className = 'status status-cancelled';
            st.hidden = false;
            const seatsLine = card.querySelector('.booking-body p.small:not(.muted)');
            if (seatsLine) { seatsLine.remove(); }
            btn.remove();
            toast(r.message, 'success');
        } catch (err) {
            btn.disabled = false;
            btn.textContent = 'Отменить';
            toast(err.message, 'error');
        }
    });
})();
