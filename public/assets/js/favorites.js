/* Избранное: переключение значка сердца без перезагрузки страницы (работает и для карточек, добавленных динамически). */
(function () {
    'use strict';
    const { postJSON, toast } = window.EventTix;

    document.addEventListener('click', async function (e) {
        const btn = e.target.closest('[data-fav]');
        if (!btn) { return; }
        e.preventDefault();
        if (btn.dataset.guest) {
            window.location.href = '/login.php?next=' + encodeURIComponent(location.pathname + location.search);
            return;
        }
        if (btn.disabled) { return; }
        btn.disabled = true;
        try {
            const r = await postJSON('/api/favorite.php', { event_id: btn.dataset.fav });
            btn.classList.toggle('is-fav', r.is_fav);
            btn.setAttribute('aria-pressed', r.is_fav ? 'true' : 'false');
            btn.setAttribute('aria-label', r.is_fav ? 'Убрать из избранного' : 'Добавить в избранное');
            const label = btn.querySelector('.fav-label');
            if (label) { label.textContent = r.is_fav ? 'В избранном' : 'В избранное'; }
            toast(r.message, 'success');
            const grid = document.getElementById('fav-grid');
            if (grid && !r.is_fav) {
                const card = btn.closest('.event-card');
                if (card) { card.remove(); }
                if (!grid.children.length) { location.reload(); }
            }
        } catch (err) {
            toast(err.message, 'error');
        } finally {
            btn.disabled = false;
        }
    });
})();
