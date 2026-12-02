/* Афиша: живой поиск и фильтры через AJAX (fetch → JSON → DOM) без перезагрузки страницы. */
(function () {
    'use strict';
    const { $, $$, icons } = window.EventTix;

    document.addEventListener('DOMContentLoaded', function () {
        const form = $('#filter-form'), results = $('#results'), pager = $('#pager');
        if (!form || !results) { return; }
        const col = $('.results-col'), loader = $('#loader'), empty = $('#empty'), errBox = $('#error-box'), count = $('#results-count');
        const loggedIn = results.dataset.loggedIn === '1';
        let controller = null, timer = null, lastPage = 1;

        const plural = function (n, one, few, many) {
            const a = Math.abs(n) % 100, b = a % 10;
            if (a > 10 && a < 20) { return many; }
            if (b > 1 && b < 5) { return few; }
            return b === 1 ? one : many;
        };

        function params(page) {
            const p = new URLSearchParams();
            new FormData(form).forEach(function (v, k) { if (String(v) !== '') { p.set(k, v); } });
            if (page > 1) { p.set('page', page); }
            return p;
        }

        function el(tag, cls, text) {
            const n = document.createElement(tag);
            if (cls) { n.className = cls; }
            if (text !== undefined) { n.textContent = text; }
            return n;
        }

        function meter(ev) {
            const total = ev.sold_total + Math.max(0, ev.available);
            if (total <= 0) { return null; }
            const pct = Math.round(ev.sold_total / total * 100);
            const wrap = el('div', 'meter-block');
            const pr = document.createElement('progress');
            pr.className = 'seat-meter ' + (pct >= 85 ? 'high' : (pct >= 60 ? 'mid' : 'low'));
            pr.max = total; pr.value = ev.sold_total;
            pr.setAttribute('aria-label', 'Заполненность: ' + pct + '%');
            pr.textContent = pct + '%';
            let text;
            if (ev.is_past) { text = 'Продано ' + ev.sold_total + ' из ' + total; }
            else if (ev.available <= 0) { text = 'Все билеты проданы'; }
            else { text = 'Занято ' + ev.sold_total + ' из ' + total + ' · осталось ' + ev.available; }
            wrap.append(pr, el('p', 'meter-text', text));
            return wrap;
        }

        function card(ev) {
            const art = el('article', 'card event-card');
            art.dataset.eventId = ev.id;
            const media = el('a', 'card-media'); media.href = ev.url;
            const img = document.createElement('img');
            img.src = ev.image; img.alt = 'Афиша: ' + ev.title; img.loading = 'lazy'; img.width = 344; img.height = 489;
            media.appendChild(img);
            media.appendChild(el('span', 'badge badge-cat', ev.category));
            if (ev.is_past) { media.appendChild(el('span', 'badge badge-past', 'Завершено')); }
            else if (ev.available <= 0) { media.appendChild(el('span', 'badge badge-sold', 'Билетов нет')); }
            const body = el('div', 'card-body');
            const h3 = el('h3', 'card-title'); const a = el('a', '', ev.title); a.href = ev.url; h3.appendChild(a);
            const when = el('p', 'card-meta'); const t = document.createElement('time'); t.dateTime = ev.starts_at; t.textContent = ev.date_label; when.appendChild(t);
            const venue = el('p', 'card-meta muted', ev.venue);
            const foot = el('div', 'card-foot');
            foot.appendChild(el('span', 'price', ev.price_label));
            if (ev.rating) {
                const rt = el('span', 'rating'); rt.title = 'Средняя оценка';
                rt.innerHTML = icons.star;
                rt.appendChild(document.createTextNode(' ' + Number(ev.rating).toFixed(1)));
                foot.appendChild(rt);
            }
            const fav = el('button', 'fav-btn' + (ev.is_fav ? ' is-fav' : ''));
            fav.innerHTML = icons.heart;
            fav.type = 'button'; fav.dataset.fav = ev.id;
            fav.setAttribute('aria-pressed', ev.is_fav ? 'true' : 'false');
            fav.setAttribute('aria-label', ev.is_fav ? 'Убрать из избранного' : 'Добавить в избранное');
            if (!loggedIn) { fav.dataset.guest = '1'; }
            foot.appendChild(fav);
            body.append(h3, when, venue);
            const m = meter(ev);
            if (m) { body.appendChild(m); }
            body.appendChild(foot);
            art.append(media, body);
            return art;
        }

        function renderPager(data) {
            pager.textContent = '';
            if (data.pages <= 1) { return; }
            const nav = el('nav', 'pagination'); nav.setAttribute('aria-label', 'Страницы');
            const link = function (page, label, cls) {
                const a = el('a', cls || '', label);
                const p = params(page); a.href = '/events.php' + (p.toString() ? '?' + p.toString() : '');
                a.dataset.page = page;
                if (page === data.page && cls === 'current') { a.setAttribute('aria-current', 'page'); }
                return a;
            };
            if (data.page > 1) { nav.appendChild(link(data.page - 1, '← Назад')); }
            const from = Math.max(1, data.page - 2), to = Math.min(data.pages, data.page + 2);
            if (from > 1) { nav.appendChild(link(1, '1')); if (from > 2) { nav.appendChild(el('span', '', '…')); } }
            for (let i = from; i <= to; i++) { nav.appendChild(link(i, String(i), i === data.page ? 'current' : '')); }
            if (to < data.pages) { if (to < data.pages - 1) { nav.appendChild(el('span', '', '…')); } nav.appendChild(link(data.pages, String(data.pages))); }
            if (data.page < data.pages) { nav.appendChild(link(data.page + 1, 'Вперёд →')); }
            pager.appendChild(nav);
        }

        async function load(page) {
            lastPage = page || 1;
            if (controller) { controller.abort(); }
            controller = new AbortController();
            const p = params(lastPage);
            loader.hidden = false; col.classList.add('is-loading'); errBox.hidden = true;
            try {
                const res = await fetch('/api/events.php?' + p.toString(), { signal: controller.signal, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                const data = await res.json();
                if (!res.ok || !data.ok) { throw new Error(data.error || 'Ошибка сервера'); }
                results.textContent = '';
                data.items.forEach(function (ev) { results.appendChild(card(ev)); });
                empty.hidden = data.items.length > 0;
                count.textContent = 'Найдено: ' + data.total + ' ' + plural(data.total, 'событие', 'события', 'событий');
                renderPager(data);
                history.replaceState(null, '', '/events.php' + (p.toString() ? '?' + p.toString() : ''));
            } catch (e) {
                if (e.name === 'AbortError') { return; }
                errBox.hidden = false;
            } finally {
                if (!controller.signal.aborted) { loader.hidden = true; col.classList.remove('is-loading'); }
            }
        }

        const debounced = function () { clearTimeout(timer); timer = setTimeout(function () { load(1); }, 320); };

        form.addEventListener('submit', function (e) { e.preventDefault(); load(1); });
        $$('input[type="search"], input[type="number"]', form).forEach(function (i) { i.addEventListener('input', debounced); });
        $$('select, input[type="radio"], input[type="checkbox"], input[type="date"]', form).forEach(function (i) { i.addEventListener('change', function () { load(1); }); });
        $('#reset-filters').addEventListener('click', function (e) {
            e.preventDefault();
            form.elements.q.value = ''; form.elements.category.value = '';
            form.elements.date_from.value = ''; form.elements.date_to.value = '';
            form.elements.price_min.value = ''; form.elements.price_max.value = '';
            form.elements.available.checked = false; form.elements.sort.value = 'date_asc';
            form.querySelector('input[name="when"][value="upcoming"]').checked = true;
            load(1);
        });
        pager.addEventListener('click', function (e) {
            const a = e.target.closest('a[data-page]');
            if (a) { e.preventDefault(); load(parseInt(a.dataset.page, 10)); window.scrollTo({ top: 0, behavior: 'smooth' }); }
        });
        $('#retry').addEventListener('click', function () { load(lastPage); });
        // смена «Когда» на «Прошедшие» удобнее сразу сортировать от новых к старым
        $$('input[name="when"]', form).forEach(function (r) {
            r.addEventListener('change', function () { form.elements.sort.value = r.value === 'past' ? 'date_desc' : 'date_asc'; });
        });
    });
})();
