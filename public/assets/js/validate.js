/* Клиентская валидация форм с атрибутом data-validate. Серверная проверка остаётся обязательной. */
(function () {
    'use strict';
    const { $$ } = window.EventTix;

    const rules = {
        required: (v) => v.trim() === '' ? 'Заполните это поле.' : '',
        email: (v) => v.trim() === '' ? 'Введите email.' : (/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) ? '' : 'Введите корректный email, например name@mail.kz.'),
        name: (v) => (v.trim().length < 2 ? 'Введите имя (минимум 2 буквы).' : (/^[\p{L}\s'.-]+$/u.test(v.trim()) ? '' : 'Имя может содержать только буквы.')),
        phone: (v) => v.trim() === '' ? 'Введите телефон.' : (phoneOk(v) ? '' : 'Телефон в формате +7 700 123 45 67.'),
        'phone-optional': (v) => (v.trim() === '' || phoneOk(v)) ? '' : 'Телефон в формате +7 700 123 45 67.',
        password: (v) => {
            if (v.length < 8) { return 'Минимум 8 символов.'; }
            if (!/\p{L}/u.test(v) || !/\d/.test(v)) { return 'Нужны хотя бы одна буква и одна цифра.'; }
            return '';
        }
    };

    function phoneOk(v) {
        const d = v.replace(/\D+/g, '');
        return (d.length === 11 && (d[0] === '7' || d[0] === '8')) || d.length === 10;
    }

    function errorBox(field) {
        const holder = field.closest('.field') || field.closest('.check') || field.parentElement;
        let box = holder.querySelector('.field-error');
        if (!box) {
            box = document.createElement('p');
            box.className = 'field-error';
            box.hidden = true;
            holder.appendChild(box);
        }
        return box;
    }

    function check(field, form) {
        if (field.disabled || field.type === 'hidden' || field.type === 'submit') { return ''; }
        const rule = field.dataset.rule || '';
        let msg = '';
        if (field.type === 'checkbox') {
            if (field.required && !field.checked) { msg = 'Нужно ваше согласие.'; }
        } else if (rule.indexOf('match:') === 0) {
            const other = form.elements[rule.slice(6)];
            msg = other && field.value !== other.value ? 'Пароли не совпадают.' : (field.value === '' ? 'Повторите пароль.' : '');
        } else if (rules[rule]) {
            msg = rules[rule](field.value);
        } else if (field.required && field.value.trim() === '') {
            msg = 'Заполните это поле.';
        }
        if (!msg && field.type === 'number' && field.value !== '') {
            const n = Number(field.value);
            if (field.min !== '' && n < Number(field.min)) { msg = 'Минимальное значение — ' + field.min + '.'; }
            if (field.max !== '' && n > Number(field.max)) { msg = 'Максимальное значение — ' + field.max + '.'; }
        }
        if (!msg && field.type === 'date' && field.required && field.value === '') { msg = 'Укажите дату.'; }
        return msg;
    }

    function show(field, msg) {
        const box = errorBox(field);
        box.textContent = msg;
        box.hidden = !msg;
        if (msg) { box.setAttribute('role', 'alert'); }
        field.classList.toggle('invalid', !!msg);
        field.classList.toggle('valid', !msg && field.value !== '' && field.type !== 'checkbox');
        field.setAttribute('aria-invalid', msg ? 'true' : 'false');
    }

    function fieldsOf(form) {
        return Array.from(form.elements).filter(function (el) {
            return /^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName) && !el.dataset.noValidate;
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        $$('form[data-validate]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                let first = null;
                fieldsOf(form).forEach(function (f) {
                    const m = check(f, form);
                    show(f, m);
                    if (m && !first) { first = f; }
                });
                if (first) {
                    e.preventDefault();
                    first.focus();
                    return;
                }
                // защита от двойной отправки
                const id = form.id;
                const btns = $$('button[type="submit"]', form).concat(id ? $$('button[form="' + id + '"]') : []);
                setTimeout(function () { btns.forEach(function (b) { b.disabled = true; }); }, 0);
                window.addEventListener('pageshow', function () { btns.forEach(function (b) { b.disabled = false; }); }, { once: true });
            });
            form.addEventListener('blur', function (e) {
                if (fieldsOf(form).includes(e.target) && (e.target.value !== '' || e.target.classList.contains('invalid'))) {
                    show(e.target, check(e.target, form));
                }
            }, true);
            form.addEventListener('input', function (e) {
                if (e.target.classList.contains('invalid')) { show(e.target, check(e.target, form)); }
            });
        });

        // индикатор надёжности пароля
        const pw = document.getElementById('password'), out = document.getElementById('pw-strength');
        if (pw && out) {
            pw.addEventListener('input', function () {
                const v = pw.value;
                if (!v) { out.textContent = ''; out.className = 'pw-strength'; return; }
                let score = 0;
                if (v.length >= 8) { score++; }
                if (v.length >= 12) { score++; }
                if (/\p{L}/u.test(v) && /\d/.test(v)) { score++; }
                if (/[^\p{L}\d]/u.test(v)) { score++; }
                const lvl = score <= 1 ? ['weak', 'слабый'] : (score === 2 ? ['mid', 'средний'] : ['strong', 'надёжный']);
                out.className = 'pw-strength ' + lvl[0];
                out.textContent = 'Пароль: ' + lvl[1];
            });
        }
    });
})();
