'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('builder-blocks');
    const emptyMessage = document.getElementById('builder-empty');

    if (!container || !emptyMessage) {
        return;
    }

    const maxBlocks = 50;
    let nextId = 0;

    const labels = {
        heading: 'Pealkiri',
        text: 'Tekst',
        image: 'Pilt',
        button: 'Nupp',
        events: 'Üritused',
        grid: 'Ruudustik',
    };

    function updateEmptyMessage() {
        emptyMessage.hidden =
        container.querySelectorAll('[data-block]').length > 0;
    }

    function makeElement(tag, attributes = {}, text = '') {
        const element = document.createElement(tag);

        Object.entries(attributes).forEach(([key, value]) => {
            if (key === 'className') {
                element.className = value;
            } else {
                element.setAttribute(key, value);
            }
        });

        if (text !== '') {
            element.textContent = text;
        }

        return element;
    }

    function makeButton(text, attribute, className, ariaLabel = '') {
        const button = makeElement(
            'button',
            {
                type: 'button',
                className,
                [attribute]: '',
            },
            text
        );

        if (ariaLabel) {
            button.setAttribute('aria-label', ariaLabel);
        }

        return button;
    }

    function addTextField(parent, labelText, name, options = {}) {
        const label = makeElement('label');

        label.append(document.createTextNode(labelText));

        const input = options.textarea
        ? makeElement('textarea', {
            name,
            rows: String(options.rows || 5),
                      maxlength: String(options.maxlength || 10000),
        })
        : makeElement('input', {
            type: 'text',
            name,
            maxlength: String(options.maxlength || 300),
        });

        if (options.placeholder) {
            input.setAttribute('placeholder', options.placeholder);
        }

        label.append(input);
        parent.append(label);

        return input;
    }

    function addGridSelect(parent, labelText, name, attribute, selected) {
        const label = makeElement('label');

        label.append(document.createTextNode(labelText));

        const select = makeElement('select', {
            name,
            [attribute]: '',
        });

        for (let number = 1; number <= 4; number++) {
            const option = makeElement(
                'option',
                { value: String(number) },
                                       String(number)
            );

            if (number === selected) {
                option.selected = true;
            }

            select.append(option);
        }

        label.append(select);
        parent.append(label);
    }

    function updateGrid(block) {
        const columns = block.querySelector('[data-grid-columns]');
        const rows = block.querySelector('[data-grid-rows]');

        if (!columns || !rows) {
            return;
        }

        const count = Number(columns.value) * Number(rows.value);

        block.querySelectorAll('[data-grid-item]').forEach((item) => {
            item.hidden = Number(item.dataset.gridIndex) >= count;
        });
    }

    function addGridFields(article, prefix, key) {
        const settings = makeElement('div', {
            className: 'builder-grid-settings',
        });

        addGridSelect(
            settings,
            'Veerge',
            `${prefix}[columns]`,
            'data-grid-columns',
            3
        );

        addGridSelect(
            settings,
            'Ridu',
            `${prefix}[rows]`,
            'data-grid-rows',
            1
        );

        article.append(settings);

        article.append(
            makeElement(
                'p',
                { className: 'hint' },
                'Lahtrid väljaspool valitud suurust on peidetud, ' +
                'kuid nende sisu säilib.'
            )
        );

        article.append(
            makeElement(
                'p',
                { className: 'hint' },
                'Iga lahtri jaoks saab valida pildi. ' +
                'JPG, PNG või WebP; kuni 5 MB faili kohta. ' +
                'Serveri piirangud võivad olla väiksemad.'
            )
        );

        const items = makeElement('div', {
            className: 'builder-grid-items',
        });

        for (let index = 0; index < 16; index++) {
            const itemPrefix = `${prefix}[items][${index}]`;

            const item = makeElement('details', {
                className: 'builder-grid-item',
                'data-grid-item': '',
                'data-grid-index': String(index),
            });

            item.append(
                makeElement('summary', {}, `Lahter ${index + 1}`)
            );

            addTextField(
                item,
                'Pealkiri',
                `${itemPrefix}[title]`,
                { maxlength: 300 }
            );

            addTextField(
                item,
                'Tekst',
                `${itemPrefix}[content]`,
                {
                    textarea: true,
                    rows: 3,
                    maxlength: 3000,
                }
            );

            const fileLabel = makeElement('label');
            fileLabel.append(document.createTextNode('Vali pilt'));

            fileLabel.append(
                makeElement('input', {
                    type: 'file',
                    name: `grid_images[${key}][${index}]`,
                    accept: 'image/jpeg,image/png,image/webp',
                })
            );

            item.append(fileLabel);

            addTextField(
                item,
                'Pildi kirjeldus',
                `${itemPrefix}[alt]`,
                { maxlength: 300 }
            );

            addTextField(
                item,
                'Nupu tekst',
                `${itemPrefix}[button_text]`,
                { maxlength: 200 }
            );

            addTextField(
                item,
                'Nupu link',
                `${itemPrefix}[url]`,
                {
                    maxlength: 2000,
                    placeholder: 'lived.php või https://...',
                }
            );

            items.append(item);
        }

        article.append(items);
        updateGrid(article);
    }

    function createBlock(type) {
        if (!Object.prototype.hasOwnProperty.call(labels, type)) {
            return;
        }

        if (container.querySelectorAll('[data-block]').length >= maxBlocks) {
            window.alert('Maksimaalselt saab lisada 50 plokki.');
            return;
        }

        const key = `new_${Date.now()}_${nextId++}`;
        const prefix = `blocks[${key}]`;

        const article = makeElement('article', {
            className: 'builder-block',
            'data-block': '',
        });

        const header = makeElement('div', {
            className: 'builder-block-header',
        });

        header.append(makeElement('h3', {}, labels[type]));

        const controls = makeElement('div', {
            className: 'builder-controls',
        });

        controls.append(
            makeButton(
                '↑',
                'data-move-up',
                'secondary',
                'Liiguta plokk üles'
            ),
            makeButton(
                '↓',
                'data-move-down',
                'secondary',
                'Liiguta plokk alla'
            ),
            makeButton(
                'Kustuta',
                'data-remove-block',
                'delete-button'
            )
        );

        header.append(controls);
        article.append(header);

        article.append(
            makeElement('input', {
                type: 'hidden',
                name: `${prefix}[type]`,
                value: type,
            })
        );

        const visibleLabel = makeElement('label', {
            className: 'builder-check',
        });

        const visible = makeElement('input', {
            type: 'checkbox',
            name: `${prefix}[visible]`,
            value: '1',
        });

        visible.checked = true;

        visibleLabel.append(
            visible,
            makeElement('span', {}, 'Nähtav avalehel')
        );

        article.append(visibleLabel);

        if (
            ['heading', 'text', 'button', 'events', 'grid'].includes(type)
        ) {
            addTextField(
                article,
                type === 'button' ? 'Nupu tekst' : 'Pealkiri',
                `${prefix}[title]`
            );
        }

        if (type === 'text') {
            addTextField(
                article,
                'Tekst',
                `${prefix}[content]`,
                {
                    textarea: true,
                    maxlength: 10000,
                }
            );
        }

        if (type === 'button') {
            addTextField(
                article,
                'Nupu link',
                `${prefix}[url]`,
                {
                    maxlength: 2000,
                    placeholder: 'lived.php või https://...',
                }
            );
        }

        if (type === 'image') {
            const fileLabel = makeElement('label');

            fileLabel.append(document.createTextNode('Vali pilt'));

            fileLabel.append(
                makeElement('input', {
                    type: 'file',
                    name: `block_images[${key}]`,
                    accept: 'image/jpeg,image/png,image/webp',
                })
            );

            article.append(fileLabel);

            addTextField(
                article,
                'Pildi kirjeldus',
                `${prefix}[alt]`,
                {
                    maxlength: 300,
                    placeholder: 'Kirjelda pilti lühidalt',
                }
            );

            article.append(
                makeElement(
                    'p',
                    { className: 'hint' },
                    'JPG, PNG või WebP; kuni 5 MB.'
                )
            );
        }

        if (type === 'events') {
            article.append(
                makeElement(
                    'p',
                    { className: 'hint' },
                    'Kuvab üritused, mida haldad admini põhilehel.'
                )
            );
        }

        if (type === 'grid') {
            addGridFields(article, prefix, key);
        }

        container.append(article);
        updateEmptyMessage();

        article.scrollIntoView({
            behavior: 'smooth',
            block: 'center',
        });
    }

    document.querySelectorAll('[data-add-block]').forEach((button) => {
        button.addEventListener('click', () => {
            createBlock(button.dataset.addBlock);
        });
    });

    container.addEventListener('change', (event) => {
        const target = event.target;

        if (!(target instanceof Element)) {
            return;
        }

        if (
            target.matches('[data-grid-columns]')
            || target.matches('[data-grid-rows]')
        ) {
            const block = target.closest('[data-block]');

            if (block) {
                updateGrid(block);
            }
        }
    });

    container.addEventListener('click', (event) => {
        const target = event.target;

        if (!(target instanceof Element)) {
            return;
        }

        const button = target.closest('button');
        const block = target.closest('[data-block]');

        if (!button || !block) {
            return;
        }

        if (button.hasAttribute('data-remove-block')) {
            if (
                window.confirm(
                    'Kas eemaldada see plokk? ' +
                    'Salvesta muudatused pärast eemaldamist.'
                )
            ) {
                block.remove();
                updateEmptyMessage();
            }

            return;
        }

        if (button.hasAttribute('data-move-up')) {
            const previous = block.previousElementSibling;

            if (previous) {
                container.insertBefore(block, previous);
            }

            return;
        }

        if (button.hasAttribute('data-move-down')) {
            const next = block.nextElementSibling;

            if (next) {
                container.insertBefore(next, block);
            }
        }
    });

    container.querySelectorAll('[data-block]').forEach(updateGrid);
    updateEmptyMessage();
});
