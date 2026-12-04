<?php if ($operationPage['cashBlock'] !== null): ?>
    <div class="alert alert-warning mb-0" role="status">
        <?= e($operationPage['cashBlock']) ?>
        <?php if (\App\Security\Auth::canAccessBranch($branchId, 'reports.view')): ?>
            <a class="alert-link" href="index.php?view=caja&amp;sucursal=<?= $branchId ?>">Ir a Caja</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="mb-3 text-success"><i class="fa-solid fa-circle-check me-2" aria-hidden="true"></i>Caja abierta</p>
    <form method="post" action="index.php?view=registrar-gasto" data-operation-form>
        <?= \App\Security\Csrf::field() ?>
        <input type="hidden" name="operation_token" value="<?= e($operationPage['token']) ?>">
        <input type="hidden" name="sucursal" value="<?= $branchId ?>">
        <div class="row g-3">
            <div class="col-12 col-sm-6">
                <label class="form-label" for="expenseAmount">Monto en lempiras</label>
                <div class="input-group">
                    <span class="input-group-text" aria-hidden="true">L.</span>
                    <input id="expenseAmount" name="monto_merma" class="form-control" type="number" min="1" max="1000000"
                           step="1" inputmode="numeric" value="<?= e($previous['monto_merma'] ?? '') ?>" required>
                </div>
            </div>
            <div class="col-12 col-sm-6">
                <label class="form-label" for="expenseReason">Motivo</label>
                <select id="expenseReason" name="motivo_merma" class="form-select" required>
                    <option value="">Seleccionar motivo</option>
                    <?php foreach ($operationPage['reasons'] as $reason): ?>
                        <option value="<?= e($reason) ?>" <?= ($previous['motivo_merma'] ?? '') === $reason ? 'selected' : '' ?>><?= e($reason) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label" for="expenseDescription">Descripción (opcional)</label>
                <textarea id="expenseDescription" name="descripcion_merma" class="form-control" rows="3" maxlength="500"><?= e($previous['descripcion_merma'] ?? '') ?></textarea>
            </div>
            <div class="col-12 d-grid d-sm-flex justify-content-sm-end">
                <button type="submit" class="btn btn-primary px-4">Registrar gasto</button>
            </div>
        </div>
    </form>
<?php endif; ?>
