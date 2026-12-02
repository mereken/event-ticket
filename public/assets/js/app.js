/* Общие помощники: меню, уведомления, подтверждения, AJAX-запросы. */
(function () {
    'use strict';

    const $ = (s, r) => (r || document).querySelector(s);
    const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
    const csrf = () => (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    function toast(message, type) {
        const box = document.getElementById('toasts');
        if (!box) { return; }
        const t = document.createElement('div');
        t.className = 'toast ' + (type || '');
        t.textContent = message;
        box.appendChild(t);
        setTimeout(function () { t.remove(); }, 4500);
    }

    /** Асинхронное окно подтверждения на базе <dialog>. */
    function confirmDialog(text, okLabel) {
        return new Promise(function (resolve) {
            if (typeof HTMLDialogElement === 'undefined') { resolve(window.confirm(text)); return; }
            const d = document.createElement('dialog');
            d.setAttribute('aria-label', 'Подтверждение действия');
            const p = document.createElement('p');
            p.textContent = text;
            const actions = document.createElement('div');
            actions.className = 'dialog-actions';
            const no = document.createElement('button');
            no.type = 'button'; no.className = 'btn btn-outline'; no.textContent = 'Отмена';
            const yes = document.createElement('button');
            yes.type = 'button'; yes.className = 'btn btn-danger'; yes.textContent = okLabel || 'Подтвердить';
            actions.append(no, yes);
            d.append(p, actions);
            document.body.appendChild(d);
            const done = function (v) { d.close(); d.remove(); resolve(v); };
            no.addEventListener('click', function () { done(false); });
            yes.addEventListener('click', function () { done(true); });
            d.addEventListener('cancel', function (e) { e.preventDefault(); done(false); });
            d.showModal();
            no.focus();
        });
    }

    /** POST с CSRF-токеном; возвращает разобранный JSON или бросает Error с понятным текстом. */
    async function postJSON(url, data) {
        const body = new URLSearchParams(data || {});
        let res;
        try {
            res = await fetch(url, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrf() }, body: body
            });
        } catch (e) {
            throw new Error('Нет соединения с сервером. Проверьте интернет и повторите.');
        }
        let json = null;
        try { json = await res.json(); } catch (e) { /* не JSON */ }
        if (!res.ok || !json || json.ok === false) {
            const err = new Error((json && json.error) || 'Ошибка сервера (' + res.status + ').');
            err.status = res.status;
            throw err;
        }
        return json;
    }

    async function getJSON(url, opts) {
        const res = await fetch(url, Object.assign({ credentials: 'same-origin', headers: { 'Accept': 'application/json' } }, opts || {}));
        let json = null;
        try { json = await res.json(); } catch (e) { /* не JSON */ }
        if (!res.ok || !json || json.ok === false) {
            throw new Error((json && json.error) || 'Ошибка сервера (' + res.status + ').');
        }
        return json;
    }

    const money = (n) => new Intl.NumberFormat('ru-RU').format(Math.round(n)) + '\u00a0₸';

    // встроенные SVG-иконки (используются при построении карточек в JS; статичные доверенные строки)
    const svg = (d) => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' + d + '"/></svg>';
    const icons = {
        heart: svg('M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z'),
        star: svg('M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z')
    };

    window.EventTix = { $: $, $$: $$, csrf: csrf, toast: toast, confirmDialog: confirmDialog, postJSON: postJSON, getJSON: getJSON, money: money, icons: icons };

    document.addEventListener('DOMContentLoaded', function () {
        // мобильное меню
        const burger = $('.burger'), nav = $('#main-nav');
        if (burger && nav) {
            burger.addEventListener('click', function () {
                const open = nav.classList.toggle('open');
                burger.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }
        // закрытие сообщений
        document.addEventListener('click', function (e) {
            const b = e.target.closest('.alert-close');
            if (b) { b.closest('.alert').remove(); }
        });
        // показать/скрыть пароль
        $$('.pw-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = btn.parentElement.querySelector('input');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Скрыть пароль' : 'Показать пароль');
            });
        });
        // подтверждение для форм и кнопок
        document.addEventListener('submit', function (e) {
            const f = e.target;
            if (f.dataset && f.dataset.confirm && !f.dataset.confirmed) {
                e.preventDefault();
                confirmDialog(f.dataset.confirm).then(function (ok) {
                    if (ok) { f.dataset.confirmed = '1'; f.requestSubmit(e.submitter || undefined); }
                });
            }
        });
        document.addEventListener('click', function (e) {
            const b = e.target.closest('[data-confirm-btn]');
            if (b && !b.dataset.confirmed) {
                e.preventDefault();
                confirmDialog(b.dataset.confirmBtn).then(function (ok) {
                    if (ok) { b.dataset.confirmed = '1'; if (b.form) { b.form.requestSubmit(b); } }
                });
            }
        });
        // кнопка «Назад»: возвращаемся на предыдущую страницу (с фильтрами), только если пришли из каталога
        document.addEventListener('click', function (e) {
            const a = e.target.closest('a[data-back]');
            if (!a || !document.referrer) { return; }
            try {
                const ref = new URL(document.referrer);
                const okPaths = ['/', '/index.php', '/events.php', '/favorites.php', '/my_bookings.php'];
                if (ref.origin === location.origin && okPaths.indexOf(ref.pathname) !== -1 && history.length > 1) {
                    e.preventDefault();
                    history.back();
                }
            } catch (err) { /* переходим по ссылке */ }
        });
        // печать билета
        $$('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
        // индикаторы заполняемости (ширина задаётся через CSSOM — это разрешено CSP)
        $$('.meter[data-value]').forEach(function (m) {
            const v = Math.max(0, Math.min(100, parseFloat(m.dataset.value) || 0));
            m.firstElementChild.style.width = v + '%';
        });
    });
})();
