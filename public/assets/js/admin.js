(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        const venueSel = document.getElementById('venue_id');
        const gSeat = document.getElementById('grp-seating'), gQty = document.getElementById('grp-qty');
        if (!venueSel || !gSeat || !gQty) { return; }

        const seatTotalEl = document.getElementById('seat-total');
        const seatInfoEl = document.getElementById('venue-layout-info');
        const stdQty = document.getElementById('std_qty');
        const vipQty = document.getElementById('vip_qty');

        function syncVenue() {
            const opt = venueSel.options[venueSel.selectedIndex];
            if (!opt || !opt.value) {
                gSeat.hidden = true;
                gQty.hidden = true;
                if (seatInfoEl) { seatInfoEl.textContent = ''; }
                return;
            }
            const layout = opt.dataset.layout || 'none';
            const cap = parseInt(opt.dataset.capacity, 10) || 0;
            const rows = parseInt(opt.dataset.rows, 10) || 0;
            const per = parseInt(opt.dataset.perRow, 10) || 0;
            const vip = parseInt(opt.dataset.vipRows, 10) || 0;
            const totalSeats = rows * per;

            const hasSeats = layout !== 'none';
            gSeat.hidden = !hasSeats;
            gQty.hidden = hasSeats;

            if (seatInfoEl) {
                if (!hasSeats) {
                    seatInfoEl.textContent = 'Площадка без мест. Максимум билетов: ' + cap + '.';
                } else if (layout === 'tables') {
                    seatInfoEl.textContent = 'Схема столиков: ' + rows + ' столов по ' + per + ' мест (VIP-столов: ' + vip + '), лимит площадки: ' + cap + '.';
                } else if (layout === 'arena') {
                    seatInfoEl.textContent = 'Круговая схема арены: ' + rows + ' колец по ' + per + ' мест (VIP-колец: ' + vip + '), лимит площадки: ' + cap + '.';
                } else {
                    seatInfoEl.textContent = 'Схема зала со сценой: ' + rows + ' рядов по ' + per + ' мест (VIP-рядов: ' + vip + '), лимит площадки: ' + cap + '.';
                }
            }

            if (seatTotalEl && hasSeats) {
                seatTotalEl.textContent = 'Мест по схеме площадки: ' + totalSeats + ' (вместимость: ' + cap + ')';
            }
            if (stdQty) { stdQty.max = cap; }
            if (vipQty) { vipQty.max = cap; }
        }

        venueSel.addEventListener('change', syncVenue);
        syncVenue();
    });
})();