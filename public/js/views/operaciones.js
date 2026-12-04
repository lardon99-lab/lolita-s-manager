(() => {
    const form = document.querySelector('[data-operation-form]');
    if (!form) return;

    const item = document.getElementById('wasteItem');
    if (item) {
        const quantity = document.getElementById('wasteQuantity');
        const stockLabel = document.getElementById('wasteStock');

        function syncStock() {
            const stock = item.selectedOptions[0]?.dataset.stock;
            const message = stock ? `Existencias: ${stock} unid.` : 'Selecciona un artículo para ver las existencias.';
            if (stockLabel.textContent !== message) stockLabel.textContent = message;
            if (stock) quantity.max = stock;
            else quantity.removeAttribute('max');
        }

        const searchOptions = form.elements.tipo.value === 'insumo'
            ? { singular: 'insumo', plural: 'insumos', icon: 'fa-glass-water' }
            : { icon: 'fa-box' };
        window.ProductCombobox?.create(item, searchOptions).sync();
        item.addEventListener('change', syncStock);
        form.addEventListener('input', syncStock);
        syncStock();
    }

    let submitting = false;
    form.addEventListener('submit', (event) => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        window.AppFormValidation.setSubmitting(form, true);
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        window.AppFormValidation.setSubmitting(form, false);
    });
})();
