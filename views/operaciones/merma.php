<nav class="row g-2 mb-3" aria-label="Tipo de inventario">
    <?php foreach (['producto' => 'Productos', 'insumo' => 'Vasos e insumos'] as $key => $label): ?>
        <div class="col-6 d-grid">
            <a class="btn <?= $kind === $key ? 'btn-primary' : 'btn-outline-primary' ?>"
               href="index.php?view=registrar-merma&amp;sucursal=<?= $branchId ?>&amp;tipo=<?= e($key) ?>"
               <?= $kind === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        </div>
    <?php endforeach; ?>
</nav>

<?php if ($operationPage['token'] === null): ?>
    <p class="mb-0 text-muted">No hay <?= $kind === 'insumo' ? 'vasos o insumos' : 'productos' ?> con existencias en esta sucursal.</p>
<?php else: ?>
    <?php $item = $operationPage['selectedItem']; ?>
    <form method="post" action="index.php?view=registrar-merma" data-operation-form>
        <?= \App\Security\Csrf::field() ?>
        <input type="hidden" name="operation_token" value="<?= e($operationPage['token']) ?>">
        <input type="hidden" name="sucursal" value="<?= $branchId ?>">
        <input type="hidden" name="tipo" value="<?= e($kind) ?>">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="wasteItem"><?= $kind === 'insumo' ? 'Vaso o insumo' : 'Producto' ?></label>
                <select id="wasteItem" name="articulo" class="form-select" data-native-select="true" required
                        data-placeholder="<?= $kind === 'insumo' ? 'Buscar vaso o insumo' : 'Buscar producto por nombre o categoría' ?>">
                    <option value="">Seleccionar artículo</option>
                    <?php foreach ($operationPage['items'] as $option): ?>
                        <option value="<?= (int) $option['id'] ?>" data-nombre="<?= e($option['name']) ?>"
                                data-categoria="<?= e($option['category']) ?>" data-stock="<?= (int) $option['stock'] ?>"
                                data-detail="<?= e($option['category'] === '' ? $option['stock'] . ' unid.' : $option['category'] . ' · ' . $option['stock'] . ' unid.') ?>"
                                <?= (int) $option['id'] === (int) ($item['id'] ?? 0) ? 'selected' : '' ?>><?= e($option['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text" id="wasteStock" aria-live="polite"><?= $item ? 'Existencias: ' . (int) $item['stock'] . ' unid.' : 'Selecciona un artículo para ver las existencias.' ?></div>
            </div>
            <div class="col-12 col-sm-6">
                <label class="form-label" for="wasteQuantity">Cantidad a descontar</label>
                <input type="number" id="wasteQuantity" name="cantidad" class="form-control" inputmode="numeric" min="1" step="1"
                       <?= $item ? 'max="' . (int) $item['stock'] . '"' : '' ?> value="<?= e($previous['cantidad'] ?? '') ?>" aria-describedby="wasteStock" required>
            </div>
            <div class="col-12 col-sm-6">
                <label class="form-label" for="wasteReason">Motivo</label>
                <select id="wasteReason" name="motivo" class="form-select" required>
                    <option value="">Seleccionar motivo</option>
                    <?php foreach ($operationPage['reasons'] as $reason): ?>
                        <option value="<?= e($reason) ?>" <?= ($previous['motivo'] ?? '') === $reason ? 'selected' : '' ?>><?= e($reason) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 d-grid d-sm-flex justify-content-sm-end">
                <button type="submit" class="btn btn-danger px-4">Registrar merma</button>
            </div>
        </div>
    </form>
    <script src="js/components/product-combobox.js?v=<?= filemtime(__DIR__ . '/../../public/js/components/product-combobox.js') ?>" defer></script>
<?php endif; ?>
