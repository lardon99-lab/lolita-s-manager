<?php
$isExpense = $view === 'registrar-gasto';
$title = $isExpense ? 'Registrar gasto' : 'Registrar merma';
?>
<div class="container-fluid app-page p-2 p-md-4">
    <header class="app-page-header">
        <div class="app-page-header__main">
            <span class="app-page-header__icon" aria-hidden="true">
                <i class="fa-solid <?= $isExpense ? 'fa-money-bill-transfer' : 'fa-box-open' ?>"></i>
            </span>
            <div class="app-page-header__copy">
                <h2 class="app-page-header__title"><?= e($title) ?></h2>
                <p class="app-page-header__subtitle"><?= $isExpense ? 'Registra una salida de efectivo en la jornada abierta.' : 'Descuenta productos o vasos del inventario de tu sucursal.' ?></p>
            </div>
        </div>
    </header>

    <div class="app-panel card mt-3">
        <div class="card-body p-3 p-md-4">
            <?php if (isset($operationError)): ?>
                <p class="alert alert-danger" role="alert"><?= e($operationError) ?></p>
                <a href="index.php?view=<?= e($view) ?>">Volver a seleccionar sucursal</a>
            <?php elseif ($operationPage['branches'] === []): ?>
                <p class="mb-0 text-muted">No tienes sucursales activas asignadas para esta operación.</p>
            <?php else: ?>
                <?php
                $branchId = $operationPage['branchId'];
                $kind = $operationPage['kind'];
                $branch = $operationPage['branches'][$branchId] ?? null;
                $flash = $operationPage['flash'];
                $previous = $flash['input'] ?? [];
                ?>
                <?php if (count($operationPage['branches']) === 1): ?>
                    <p class="mb-3"><i class="fa-solid fa-store me-2 text-primary" aria-hidden="true"></i><strong><?= e($branch['nombre_sucursal'] ?? '') ?></strong></p>
                <?php else: ?>
                    <form method="get" class="row g-2 align-items-end mb-4">
                        <input type="hidden" name="view" value="<?= e($view) ?>">
                        <?php if (!$isExpense): ?><input type="hidden" name="tipo" value="<?= e($kind) ?>"><?php endif; ?>
                        <div class="col-12 col-sm-8 col-lg-5">
                            <label class="form-label" for="operationBranch">Sucursal</label>
                            <select id="operationBranch" name="sucursal" class="form-select" required>
                                <option value="">Seleccionar sucursal</option>
                                <?php foreach ($operationPage['branches'] as $id => $option): ?>
                                    <option value="<?= (int) $id ?>" <?= (int) $id === $branchId ? 'selected' : '' ?>><?= e($option['nombre_sucursal']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-auto d-grid">
                            <button type="submit" class="btn btn-outline-primary">Aplicar sucursal</button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if ($flash !== null && $flash['message'] !== $operationPage['cashBlock']): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'success' ? 'status' : 'alert' ?>"><?= e($flash['message']) ?></div>
                <?php endif; ?>

                <?php if ($branchId === null): ?>
                    <p class="mb-0 text-muted">Selecciona la sucursal para continuar.</p>
                <?php else: ?>
                    <?php include __DIR__ . ($isExpense ? '/gasto.php' : '/merma.php'); ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="js/views/operaciones.js?v=<?= filemtime(__DIR__ . '/../../public/js/views/operaciones.js') ?>" defer></script>
