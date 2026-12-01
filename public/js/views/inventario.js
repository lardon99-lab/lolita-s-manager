const pastelRadio = document.getElementById('tipoPastel');
const panaderiaRadio = document.getElementById('tipoPanaderia');
const typeRadios = Array.from(document.querySelectorAll('input[name="tipo_producto"]'));
const camposPastel = document.getElementById('camposPastel');
const camposPanaderia = document.getElementById('camposPanaderia');
const camposBebida = document.getElementById('camposBebida');
const camposBatido = document.getElementById('camposBatido');
const newProductCustomizationContainer = document.getElementById('newProductCustomizationGroups');
const newProductCustomizationEditor = newProductCustomizationContainer
    ? CakeConfigurationEditor.create(newProductCustomizationContainer)
    : null;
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
const supplyWasteForm = document.getElementById('formRegistrarMermaInsumo');
const supplyWasteId = document.getElementById('supplyWasteId');
const supplyWasteName = document.getElementById('supplyWasteName');
const supplyWasteStock = document.getElementById('supplyWasteStock');
const supplyWasteQuantity = document.getElementById('supplyWasteQuantity');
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

document.querySelectorAll('[data-supply-waste]').forEach((button) => {
    button.addEventListener('click', () => {
        const stock = Math.max(0, Number(button.dataset.supplyStock) || 0);
        supplyWasteForm?.reset();
        supplyWasteId.value = button.dataset.supplyId || '';
        supplyWasteName.textContent = button.dataset.supplyName || 'Vaso';
        supplyWasteStock.textContent = button.dataset.supplyStock || '0';
        supplyWasteQuantity.max = String(Math.max(1, Math.floor(stock)));
        supplyWasteQuantity.value = '';
        const reason = document.getElementById('supplyWasteReason');
        if (reason instanceof HTMLSelectElement) reason.dispatchEvent(new CustomEvent('app-select-sync'));
    });
});

supplyWasteForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!supplyWasteForm.reportValidity()) return;
    const submit = supplyWasteForm.querySelector('[type="submit"]');
    submit.disabled = true;
    try {
        const response = await fetch('api.php?resource=inventario&action=registrar_merma_insumo', {
            method: 'POST',
            body: new FormData(supplyWasteForm),
        });
        const result = await response.json();
        if (!response.ok || result.status !== 'success') {
            throw new Error(result.message || 'No fue posible registrar la merma.');
        }
        await Swal.fire('Merma registrada', result.message, 'success');
        location.reload();
    } catch (error) {
        Swal.fire('Error', error.message || 'No fue posible conectar con el servidor.', 'error');
        submit.disabled = false;
    }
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
    formData.set('configuracion', JSON.stringify(pastelRadio?.checked ? newProductCustomizationEditor?.getGroups() || [] : []));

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

// 2. MANEJO DEL FORMULARIO DE MERMAS (Separado y con Delegación de Eventos)
document.addEventListener('submit', function(e) {
    // Escucha cualquier envío de formulario y verifica si es de merma
    if (e.target && e.target.classList.contains('formRegistroMerma')) {
        e.preventDefault(); 
        
        const form = e.target;
        const btnSubmit = form.querySelector('button[type="submit"]');
        
        // Bloqueo visual del botón para evitar múltiples envíos
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Procesando...';
        }

        fetch('api.php?resource=inventario&action=registrarMerma', {
            method: 'POST',
            body: new FormData(form)
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Merma Registrada!',
                    text: data.message,
                    confirmButtonColor: '#dc3545'
                }).then(() => {
                    location.reload(); 
                });
            } else {
                Swal.fire('Error', data.message, 'error');
                // Restaurar el botón si hay error
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = 'Descontar Stock'; 
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('Error', 'Hubo un problema de conexión con el servidor.', 'error');
            // Restaurar el botón si hay error
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = 'Descontar Stock';
            }
        });
    }
});
