/*
 * Редактор вопросов опроса: добавление/удаление вопросов и вариантов без перезагрузки.
 * Весь текст вставляется через textContent/value — пользовательские данные не попадают в HTML (защита от XSS).
 * Перед отправкой поля перенумеровываются по порядку на странице: questions[0], questions[1]...
 * Ограничения режимов (опубликован / есть ответы) здесь только для удобства — их проверяет сервер.
 */
(function () {
    'use strict';

    const cfg = JSON.parse(document.getElementById('poll-editor-data').textContent);
    const list = document.getElementById('questions');
    const form = document.getElementById('poll-form');
    const full = cfg.mode === 'full';
    const canReorder = cfg.mode !== 'texts';
    const errors = cfg.errors || {};

    function el(tag, attrs, children) {
        const node = document.createElement(tag);
        Object.entries(attrs || {}).forEach(([key, value]) => {
            if (value === null || value === undefined || value === false) return;
            if (key === 'text') node.textContent = value;
            else if (key === 'value') node.value = value;
            else if (key === 'checked') node.checked = !!value;
            else if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
            else node.setAttribute(key, value === true ? '' : value);
        });
        (children || []).forEach((child) => child && node.appendChild(child));
        return node;
    }

    function errorFor(key) {
        const messages = errors[key];
        return messages ? el('div', { class: 'error', text: messages[0] }) : null;
    }

    function hidden(field, value) {
        return el('input', { type: 'hidden', 'data-field': field, value: value === null || value === undefined ? '' : String(value) });
    }

    function hasOptions(type) {
        return type === 'single' || type === 'multiple';
    }

    // ---------- Вариант ответа ----------
    function optionRow(option, qIndex, oIndex) {
        const prefix = qIndex !== null && oIndex !== null ? 'questions.' + qIndex + '.options.' + oIndex : null;
        const textError = prefix ? errorFor(prefix + '.text') || errorFor(prefix + '.id') : null;
        const row = el('div', { class: 'opt' }, [
            el('div', { class: 'opt-row' }, [
                option.id ? hidden('id', option.id) : null,
                el('input', { type: 'text', 'data-field': 'text', maxlength: 128, value: option.text || '', placeholder: 'Вариант ответа', class: textError ? 'invalid' : null }),
                full ? el('button', { type: 'button', class: 'btn btn-danger btn-sm', text: '×', title: 'Удалить вариант', onclick: () => row.remove() }) : null,
            ]),
            textError,
        ]);
        return row;
    }

    // ---------- Вопрос ----------
    function questionCard(q, index) {
        const prefix = index !== null ? 'questions.' + index : null;
        const err = (field) => (prefix ? errorFor(prefix + '.' + field) : null);
        const card = el('div', { class: 'q-card' });
        let type = q.type || 'single';

        const head = el('div', { class: 'q-head' }, [
            el('strong', { 'data-number': '' }),
            el('div', { class: 'actions' }, [
                canReorder ? el('button', { type: 'button', class: 'btn btn-light btn-sm', text: '↑', title: 'Выше', onclick: () => move(card, -1) }) : null,
                canReorder ? el('button', { type: 'button', class: 'btn btn-light btn-sm', text: '↓', title: 'Ниже', onclick: () => move(card, 1) }) : null,
                full ? el('button', { type: 'button', class: 'btn btn-danger btn-sm', text: 'Удалить вопрос', onclick: () => { card.remove(); renumber(); } }) : null,
            ]),
        ]);
        card.appendChild(head);
        if (q.id) card.appendChild(hidden('id', q.id));

        // Тип
        let typeControl;
        if (full) {
            typeControl = el('select', { 'data-field': 'type' }, Object.entries(cfg.types).map(([value, label]) => el('option', { value: value, text: label })));
            typeControl.value = type;
            typeControl.addEventListener('change', () => { type = typeControl.value; renderParams(); });
        } else {
            typeControl = el('div', {}, [hidden('type', type), el('div', { class: 'muted', text: cfg.types[type] })]);
        }

        const textInput = el('input', { type: 'text', 'data-field': 'text', maxlength: 255, value: q.text || '', placeholder: 'Текст вопроса', class: err('text') ? 'invalid' : null });

        const required = q.required === undefined || q.required === null ? true : (q.required === true || q.required === 1 || q.required === '1');
        const requiredHidden = hidden('required', required ? '1' : '0');
        const requiredBox = el('input', { type: 'checkbox', checked: required, disabled: !full, onchange: (e) => { requiredHidden.value = e.target.checked ? '1' : '0'; } });

        card.appendChild(el('div', { class: 'row' }, [
            el('div', { class: 'field', style: 'flex:2 1 320px' }, [el('label', { text: 'Вопрос' }), textInput, err('text')]),
            el('div', { class: 'field' }, [el('label', { text: 'Тип' }), typeControl, err('type')]),
        ]));
        card.appendChild(el('label', { class: 'check' }, [requiredHidden, requiredBox, document.createTextNode('Обязательный вопрос')]));

        const params = el('div', { style: 'margin-top:10px' });
        card.appendChild(params);

        // Варианты из исходных данных используем один раз (при первой отрисовке)
        let initialOptions = Array.isArray(q.options) ? q.options : Object.values(q.options || {});
        let optionsBox = null;

        function renderParams() {
            // при смене типа сохраняем уже введённые варианты
            if (optionsBox) {
                initialOptions = collectOptions(optionsBox);
            }
            params.innerHTML = '';
            optionsBox = null;

            if (type === 'multiple') {
                if (full) {
                    params.appendChild(el('div', { class: 'row' }, [
                        el('div', { class: 'field' }, [el('label', { text: 'Минимум выбранных' }), el('input', { type: 'number', min: 1, 'data-field': 'min_choices', value: q.min_choices ?? 1, class: err('min_choices') ? 'invalid' : null }), err('min_choices')]),
                        el('div', { class: 'field' }, [el('label', { text: 'Максимум выбранных' }), el('input', { type: 'number', min: 1, 'data-field': 'max_choices', value: q.max_choices ?? 2, class: err('max_choices') ? 'invalid' : null }), err('max_choices')]),
                    ]));
                } else {
                    params.appendChild(hidden('min_choices', q.min_choices));
                    params.appendChild(hidden('max_choices', q.max_choices));
                    params.appendChild(el('p', { class: 'small muted', text: 'Выбрать от ' + q.min_choices + ' до ' + q.max_choices }));
                }
            }

            if (type === 'scale') {
                if (full) {
                    const select = el('select', { 'data-field': 'scale_max' }, [el('option', { value: '5', text: 'от 1 до 5' }), el('option', { value: '10', text: 'от 1 до 10' })]);
                    select.value = String(q.scale_max || 5);
                    params.appendChild(el('div', { class: 'field', style: 'max-width:240px' }, [el('label', { text: 'Шкала' }), select, err('scale_max')]));
                } else {
                    params.appendChild(hidden('scale_max', q.scale_max));
                    params.appendChild(el('p', { class: 'small muted', text: 'Шкала от 1 до ' + q.scale_max }));
                }
            }

            if (hasOptions(type)) {
                optionsBox = el('div', { 'data-options': '' });
                const firstRender = index !== null && !params.dataset.rendered;
                const source = initialOptions.length ? initialOptions : [{ text: '' }, { text: '' }];
                source.forEach((option, j) => optionsBox.appendChild(optionRow(option, firstRender ? index : null, firstRender ? j : null)));
                params.appendChild(el('label', { text: 'Варианты ответа (от 2 до 6)' }));
                params.appendChild(optionsBox);
                const optionsError = err('options');
                if (optionsError && firstRender) params.appendChild(optionsError);
                if (full) {
                    params.appendChild(el('button', {
                        type: 'button', class: 'btn btn-light btn-sm', text: '+ Вариант',
                        onclick: () => {
                            if (optionsBox.children.length >= 6) { alert('Не больше 6 вариантов.'); return; }
                            optionsBox.appendChild(optionRow({ text: '' }, null, null));
                        },
                    }));
                }
            }
            params.dataset.rendered = '1';
        }

        renderParams();
        return card;
    }

    function collectOptions(box) {
        return Array.from(box.querySelectorAll('.opt')).map((row) => {
            const id = row.querySelector('[data-field="id"]');
            return { id: id ? id.value : null, text: row.querySelector('[data-field="text"]').value };
        });
    }

    function move(card, delta) {
        const sibling = delta < 0 ? card.previousElementSibling : card.nextElementSibling;
        if (!sibling) return;
        if (delta < 0) list.insertBefore(card, sibling);
        else list.insertBefore(sibling, card);
        renumber();
    }

    function renumber() {
        Array.from(list.children).forEach((card, i) => {
            card.querySelector('[data-number]').textContent = 'Вопрос ' + (i + 1);
        });
    }

    // Перед отправкой даём полям имена questions[i][field] и questions[i][options][j][field]
    function assignNames() {
        Array.from(list.children).forEach((card, i) => {
            card.querySelectorAll('[data-field]').forEach((input) => {
                const opt = input.closest('.opt');
                if (opt) {
                    const j = Array.from(opt.parentElement.children).indexOf(opt);
                    input.name = 'questions[' + i + '][options][' + j + '][' + input.dataset.field + ']';
                } else {
                    input.name = 'questions[' + i + '][' + input.dataset.field + ']';
                }
            });
        });
    }

    (cfg.questions || []).forEach((q, i) => list.appendChild(questionCard(q, i)));
    if (!list.children.length && full) {
        list.appendChild(questionCard({ type: 'single', required: true }, null));
    }
    renumber();

    const addButton = document.getElementById('add-question');
    if (addButton) {
        addButton.addEventListener('click', () => {
            list.appendChild(questionCard({ type: 'single', required: true }, null));
            renumber();
        });
    }

    form.addEventListener('submit', assignNames);
})();
