(function () {
    'use strict';

    const code = 'product_add_ons';
    const nameKey = (name) => name.normalize('NFD').replace(/\p{M}/gu, '').trim().replace(/\s+/g, ' ').toLowerCase();

    function create(container) {
        const tariff = JSON.parse(container.dataset.cakeTariff || '{}');
        const rows = new Map();
        const presetButtons = new Map();
        let cake = false;

        container.innerHTML = `
            <details class="cake-option-group product-add-ons">
                <summary class="cake-option-group__toggle">
                    <span class="cake-option-group__identity">
                        <span class="cake-option-group__icon"><i class="fa-solid fa-plus" aria-hidden="true"></i></span>
                        <strong>Adicionales</strong>
                    </span>
                    <span class="cake-option-group__summary"><span data-add-on-count aria-live="polite"></span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></span>
                </summary>
                <div class="cake-option-group__body">
                    <details class="mb-3" data-add-on-tariff>
                        <summary class="fw-semibold">Elegir del tarifario</summary>
                        <div class="product-add-ons__tariff mt-2" data-add-on-presets></div>
                    </details>
                    <p class="small text-muted mb-2" data-add-on-empty>Este producto no tiene adicionales.</p>
                    <div class="cake-option-list" data-add-on-rows></div>
                    <button type="button" class="btn btn-outline-primary cake-add-option" data-add-on-custom>
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Agregar adicional
                    </button>
                </div>
            </details>`;
        const panel = container.querySelector('.product-add-ons');
        const tariffPanel = container.querySelector('[data-add-on-tariff]');
        const presetList = container.querySelector('[data-add-on-presets]');
        const list = container.querySelector('[data-add-on-rows]');
        const count = container.querySelector('[data-add-on-count]');
        const empty = container.querySelector('[data-add-on-empty]');
        const addCustom = container.querySelector('[data-add-on-custom]');
        const maxOptions = 25;

        function sync() {
            const usedNames = new Set([...rows.values()].map(({ name }) => nameKey(name.value)));
            const limitReached = rows.size >= maxOptions;
            presetButtons.forEach((button, name) => {
                button.disabled = limitReached || usedNames.has(nameKey(name));
            });
            empty.hidden = rows.size > 0;
            count.textContent = rows.size === 1 ? '1 adicional' : `${rows.size} adicionales`;
            addCustom.disabled = limitReached;
        }

        function addOption(option = {}, focus = false) {
            if (rows.size >= maxOptions) return;
            const initialName = option.nombre || '';
            const preset = cake && Object.hasOwn(tariff, initialName) ? tariff[initialName] : null;
            const [minimum, maximum] = preset || [0, 1000000];
            const fixed = minimum === maximum;
            const row = document.createElement('div');
            row.className = 'cake-option-row product-add-ons__row';
            row.innerHTML = `
                <label class="cake-option-row__name"><span>Nombre</span><input class="form-control" maxlength="80" required></label>
                <label class="cake-option-row__price"><span>Recargo</span><span class="input-group">
                    <span class="input-group-text">L.</span><input class="form-control" type="number" inputmode="numeric" step="1" required>
                </span></label>
                <button type="button" class="btn btn-outline-danger cake-option-row__remove" aria-label="Quitar adicional"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`;
            const [name, price] = row.querySelectorAll('input');
            name.value = initialName;
            name.placeholder = 'Ej. Decoración especial';
            name.readOnly = Boolean(preset);
            price.min = String(minimum);
            price.max = String(maximum);
            price.readOnly = fixed;
            price.value = fixed ? String(minimum) : option.recargo == null ? '' : String(Number(option.recargo));
            if (preset && !fixed) price.placeholder = `${minimum} a ${maximum}`;
            name.addEventListener('input', sync);
            row.querySelector('button').addEventListener('click', () => {
                rows.delete(row);
                row.remove();
                sync();
                (addCustom.disabled ? panel.querySelector('summary') : addCustom).focus();
            });
            rows.set(row, { name, price });
            list.appendChild(row);
            sync();
            if (focus) {
                if (preset) tariffPanel.open = false;
                (fixed ? row.querySelector('button') : preset ? price : name).focus();
            }
        }

        Object.entries(tariff).forEach(([name, [minimum, maximum]]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-outline-primary text-start';
            const label = document.createElement('strong');
            label.textContent = name;
            const price = document.createElement('small');
            price.className = 'd-block';
            price.textContent = minimum === maximum ? `L. ${minimum}` : `L. ${minimum} a L. ${maximum}`;
            button.append(label, price);
            button.addEventListener('click', () => addOption({ nombre: name }, true));
            presetButtons.set(name, button);
            presetList.appendChild(button);
        });

        addCustom.addEventListener('click', () => addOption({}, true));
        container.addEventListener('invalid', () => { panel.open = true; }, true);

        function setOptions(options, type) {
            cake = type === 'pastel';
            panel.open = options.length > 0;
            tariffPanel.hidden = !cake;
            tariffPanel.open = false;
            rows.clear();
            list.replaceChildren();
            options.forEach((option) => addOption(option));
            sync();
        }

        function getGroup() {
            if (rows.size === 0) return null;
            return {
                codigo: code,
                nombre: 'Adicionales',
                obligatorio: false,
                maximo: rows.size,
                opciones: [...rows.values()].map(({ name, price }) => ({ nombre: name.value.trim(), recargo: price.value })),
            };
        }

        setOptions([], '');
        return { setOptions, getGroup, sync };
    }

    window.ProductAddOnsEditor = { code, create };
})();
