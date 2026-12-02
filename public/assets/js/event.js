/* Страница события: автообновление наличия билетов. */
(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        const table = document.getElementById('tickets-table');
        if (!table) { return; }
        const id = table.dataset.eventId;
        async function refresh() {
            if (document.hidden) { return; }
            try {
                const r = await window.EventTix.getJSON('/api/availability.php?event_id=' + encodeURIComponent(id));
                r.types.forEach(function (t) {
                    const cell = table.querySelector('tr[data-type-id="' + t.id + '"] .avail');
                    if (cell) { cell.textContent = t.available > 0 ? String(t.available) : 'нет'; }
                });
            } catch (e) { /* тихо: следующая попытка через интервал */ }
        }
        setInterval(refresh, 20000);
        document.addEventListener('visibilitychange', refresh);
    });
})();
