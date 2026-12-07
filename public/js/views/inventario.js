const typeRadios = Array.from(document.querySelectorAll('input[name="tipo_producto"]'));
const camposPastel = document.getElementById('camposPastel');
const camposPanaderia = document.getElementById('camposPanaderia');
const camposBebida = document.getElementById('camposBebida');
const camposBatido = document.getElementById('camposBatido');
const newProductCustomizationContainer = document.getElementById('newProductCustomizationGroups');
const newProductCustomizationEditor = newProductCustomizationContainer
    ? CakeConfigurationEditor.create(newProductCustomizationContainer)
    : null;
const newProductAddOns = new Map();
document.querySelectorAll('[data-product-add-ons]').forEach((element) => {
    const type = element.dataset.productAddOns;
    const editor = ProductAddOnsEditor.create(element);
    editor.setOptions([], type);
    newProductAddOns.set(type, editor);
});
const allowCakeDesign = document.getElementById('allowCakeDesign');
const cakeDesignPolicyFields = document.getElementById('cakeDesignPolicyFields');
const beverageAllowMilk = document.getElementById('beverageAllowMilk');
const beverageMilkFields = document.getElementById('beverageMilkFields');
const beverageAllowFlavoring = document.getElementById('beverageAllowFlavoring');
const beverageFlavoringFields = document.getElementById('beverageFlavoringFields');
const inventoryProductSearch = document.getElementById('inventoryProductSearch');
const inventoryProductSearchClear = document.getElementById('inventoryProductSearchClear');
const inventoryProductSearchCount = document.getElementById('inventoryProductSearchCount');
const inventoryProductSearchEmpty = document.getElementById('inventoryProductSearchEmpty');
const inventoryProductRows = Array.from(document.querySelectorAll('[data-inventory-product]'));
function normalizeInventorySearch(value) {
    return String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase('es')
        .trim();
}

function filterInventoryProducts() {
    if (!inventoryProductSearch) return;
    const term = normalizeInventorySearch(inventoryProductSearch.value);
    let visible = 0;
    inventoryProductRows.forEach((row) => {
        const matches = !term || normalizeInventorySearch(row.dataset.search).includes(term);
        row.hidden = !matches;
        if (matches) visible += 1;
    });
    inventoryProductSearchClear.hidden = term === '';
    inventoryProductSearchEmpty.hidden = visible !== 0;
    inventoryProductSearchCount.textContent = `${visible} ${visible === 1 ? 'producto' : 'productos'}`;
}

inventoryProductSearch?.addEventListener('input', filterInventoryProducts);
inventoryProductSearch?.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || inventoryProductSearch.value === '') return;
    inventoryProductSearch.value = '';
    filterInventoryProducts();
});
inventoryProductSearchClear?.addEventListener('click', () => {
    inventoryProductSearch.value = '';
    filterInventoryProducts();
    inventoryProductSearch.focus();
});
function syncBeverageOptions() {
    const beverageActive = typeRadios.find((radio) => radio.checked)?.value === 'bebida';
    [
        [beverageAllowMilk, beverageMilkFields],
        [beverageAllowFlavoring, beverageFlavoringFields],
    ].forEach(([toggle, fields]) => {
        if (!toggle || !fields) return;
        toggle.disabled = !beverageActive;
        const enabled = beverageActive && toggle.checked;
        fields.hidden = !enabled;
        fields.querySelectorAll('input, textarea, select').forEach((control) => { control.disabled = !enabled; });
    });
}

function actualizarVistaTipoProducto() {
    const type = typeRadios.find((radio) => radio.checked)?.value || 'pastel';
    const sections = { pastel: camposPastel, panaderia: camposPanaderia, bebida: camposBebida, batido: camposBatido };
    Object.entries(sections).forEach(([sectionType, section]) => {
        if (!section) return;
        const active = type === sectionType;
        section.hidden = !active;
        section.style.display = active ? 'block' : 'none';
        section.querySelectorAll('input, select, textarea, button').forEach((control) => {
            control.disabled = !active;
            if (control instanceof HTMLSelectElement) control.dispatchEvent(new CustomEvent('app-select-sync'));
        });
    });
    document.querySelectorAll('[data-product-stock-input]').forEach((input) => {
        input.disabled = type === 'bebida' || type === 'batido';
        input.closest('.col-12')?.classList.toggle('opacity-50', input.disabled);
    });
    newProductAddOns.get(type)?.sync();
    syncBeverageOptions();
}

typeRadios.forEach((radio) => radio.addEventListener('change', actualizarVistaTipoProducto));

actualizarVistaTipoProducto();

const cakePortions = document.getElementById('cakePortions');
const cakePortionsMax = document.getElementById('cakePortionsMax');
cakePortions?.addEventListener('input', () => {
    cakePortionsMax.min = String(Math.max(1, cakePortions.valueAsNumber || 1));
});

allowCakeDesign?.addEventListener('change', () => {
    cakeDesignPolicyFields?.classList.toggle('d-none', !allowCakeDesign.checked);
});

beverageAllowMilk?.addEventListener('change', syncBeverageOptions);
beverageAllowFlavoring?.addEventListener('change', syncBeverageOptions);

// 1. MANEJO DEL FORMULARIO DE NUEVO PRODUCTO
document.getElementById('formNuevoProducto').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const type = formData.get('tipo_producto');
    const groups = type === 'pastel' ? newProductCustomizationEditor?.getGroups() || [] : [];
    const addOns = newProductAddOns.get(type)?.getGroup();
    if (addOns) groups.push(addOns);
    formData.set('configuracion', JSON.stringify(groups));

    Swal.fire({
        title: 'Procesando...',
        text: 'Guardando el nuevo producto',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

        fetch('api.php?resource=inventario&action=registrar', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: '¡Logrado!',
                text: data.message,
                confirmButtonColor: '#ff85a2' // Color principal adaptado
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire('Error', 'Hubo un problema con la conexión', 'error');
    });
});
