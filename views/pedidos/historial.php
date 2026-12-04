<?php
require_once '../app/controllers/PedidoController.php';
$pedidosCtrl = new PedidoController();

// 1. Establecer la fecha de HOY por defecto para el control de caja diario
$hoy = date('Y-m-d');
$filtros = \App\Http\Input\ReportFilters::from($_GET, $hoy);

$database = new Database();
$db = $database->getConnection();
$allowedBranches = \App\Security\Auth::allowedBranches('reports.view');
if ($allowedBranches === null) {
    $listaSucursales = $db->query("SELECT id_sucursal, nombre_sucursal FROM sucursales WHERE estado = 'Activa' ORDER BY nombre_sucursal")->fetchAll(PDO::FETCH_ASSOC);
} elseif ($allowedBranches === []) {
    $listaSucursales = [];
} else {
    $holders = implode(',', array_fill(0, count($allowedBranches), '?'));
    $branchStmt = $db->prepare("SELECT id_sucursal, nombre_sucursal FROM sucursales WHERE estado = 'Activa' AND id_sucursal IN ($holders) ORDER BY nombre_sucursal");
    $branchStmt->execute($allowedBranches);
    $listaSucursales = $branchStmt->fetchAll(PDO::FETCH_ASSOC);
}
$esAdmin = count($listaSucursales) > 1;

// 3. Configuramos los filtros asegurando la sucursal asignada para los empleados
if ($filtros['sucursal'] !== null && !\App\Security\Auth::canAccessBranch($filtros['sucursal'], 'reports.view')) {
    throw new InvalidArgumentException('La sucursal seleccionada no esta disponible.');
}

// Obtención de datos filtrados para la vista general
$ventas = $pedidosCtrl->obtenerHistorialVentas($filtros);
$mermas = $pedidosCtrl->obtenerMermas($filtros);

// Cálculos de Caja Reales
$resumenIngresos = $pedidosCtrl->obtenerResumenIngresosCaja($filtros);
$totalIngresos = $resumenIngresos['total'];
$ingresosPorMetodo = $resumenIngresos['by_method'];
$totalGastos = array_sum(array_column($mermas, 'monto'));
$totalCajaReal = round($ingresosPorMetodo['Efectivo'] - $totalGastos, 2);
$receiptPage = max(1, (int) filter_var($_GET['pagina_comprobantes'] ?? $_GET['pagina_tarjeta'] ?? 1, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 100000],
]));
$paymentReceipts = $pedidosCtrl->obtenerComprobantesElectronicos($filtros, $receiptPage);
?>

<div class="container-fluid app-page p-2 p-md-4">
    <header class="app-page-header">
        <div class="app-page-header__main">
            <span class="app-page-header__icon" aria-hidden="true"><i class="fa-solid fa-chart-column"></i></span>
            <div class="app-page-header__copy">
                <h2 class="app-page-header__title">Explorador de ventas</h2>
                <p class="app-page-header__subtitle">Historial de transacciones y flujo de caja.</p>
            </div>
        </div>
            <div class="app-page-header__actions">
                <div class="history-balance text-start">
                <div class="d-flex justify-content-between align-items-center mb-1 gap-4">
                    <span class="small fw-bold text-uppercase text-muted">Efectivo neto registrado</span>
                    <?php if (\App\Security\Auth::hasPermission('cash.adjust')): ?>
                    <a class="btn btn-outline-primary btn-sm rounded-pill fw-bold"
                       href="index.php?view=registrar-gasto<?= $filtros['sucursal'] !== null && \App\Security\Auth::canAccessBranch($filtros['sucursal'], 'cash.adjust') ? '&amp;sucursal=' . $filtros['sucursal'] : '' ?>">
                        <i class="fa-solid fa-minus-circle me-1" aria-hidden="true"></i> Registrar gasto
                    </a>
                    <?php endif; ?>
                </div>
                    <strong class="history-balance__value">L. <?= \App\Support\View::money($totalCajaReal) ?></strong>
                    <small class="text-muted mt-1 d-block">Total cobrado en el periodo: L. <?= \App\Support\View::money($totalIngresos) ?></small>
                    <?php if($totalGastos > 0): ?>
                        <small class="text-danger mt-1 d-block"><i class="fa-solid fa-arrow-trend-down me-1"></i> - L. <?= \App\Support\View::money($totalGastos) ?> en gastos</small>
                    <?php endif; ?>
                </div>
            </div>
    </header>

    <div class="app-toolbar">
            <form method="GET" action="index.php" class="row g-3 align-items-end">
                <input type="hidden" name="view" value="ventas-historial">
                
                <div class="col-12 col-md-4 col-xl">
                    <label class="small fw-bold mb-1 text-muted text-uppercase">Buscar:</label>
                    <div class="input-group shadow-sm rounded-3 border-0 overflow-hidden">
                        <span class="input-group-text bg-white border-0 px-2"><i class="fa-solid fa-magnifying-glass text-primary"></i></span>
                        <input type="text" name="busqueda" class="form-control bg-white border-0 py-2 px-1" placeholder="Cliente o #" value="<?= htmlspecialchars($filtros['busqueda'] ?? '') ?>">
                    </div>
                </div>

                <?php if($esAdmin): ?>
                <div class="col-12 col-md-4 col-xl">
                    <label class="small fw-bold mb-1 text-muted text-uppercase">Sucursal:</label>
                    <select name="sucursal" class="form-select border-0 shadow-sm py-2">
                        <option value="">Todas</option>
                        <?php foreach($listaSucursales as $suc): ?>
                            <option value="<?= (int) $suc['id_sucursal'] ?>" <?= ($filtros['sucursal'] == $suc['id_sucursal']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($suc['nombre_sucursal']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="col-12 col-md-4 col-xl">
                    <label class="small fw-bold mb-1 text-muted text-uppercase">Tipo:</label>
                    <select name="tipo" class="form-select border-0 shadow-sm py-2">
                        <option value="">Todos</option>
                        <option value="Pedido" <?= $filtros['tipo'] == 'Pedido' ? 'selected' : '' ?>>Reservas</option>
                        <option value="Venta" <?= $filtros['tipo'] == 'Venta' ? 'selected' : '' ?>>Mostrador</option>
                    </select>
                </div>

                <div class="col-6 col-md-6 col-xl">
                    <label class="small fw-bold mb-1 text-muted text-uppercase">Desde:</label>
                    <input id="historyDateFrom" type="date" name="desde" class="form-control border-0 shadow-sm py-2" value="<?= e($filtros['desde']) ?>" max="<?= e($filtros['hasta']) ?>" data-app-date data-date-peer="#historyDateTo" data-date-boundary="min" required>
                </div>

                <div class="col-6 col-md-6 col-xl">
                    <label class="small fw-bold mb-1 text-muted text-uppercase">Hasta:</label>
                    <input id="historyDateTo" type="date" name="hasta" class="form-control border-0 shadow-sm py-2" value="<?= e($filtros['hasta']) ?>" min="<?= e($filtros['desde']) ?>" data-app-date data-date-peer="#historyDateFrom" data-date-boundary="max" required>
                </div>

                <div class="col-12 col-xl-auto mt-3 mt-xl-0">
                    <div class="d-flex flex-column flex-sm-row gap-2">
                        
                        <button type="submit" class="btn btn-primary rounded-3 fw-bold shadow-sm px-4 py-2 text-uppercase">
                            Filtrar
                        </button>
                        
                        <div class="d-flex gap-2">
                            <?php 
                            $urlPdf = "exportar_pdf.php?" . http_build_query(['sucursal' => $filtros['sucursal']]);
                            ?>
                            <button type="button" id="btnExportarPdf" class="btn btn-dark rounded-3 shadow-sm px-3 py-2 flex-fill d-flex align-items-center justify-content-center" data-base-url="<?= e($urlPdf) ?>" data-current-branch="<?= e($filtros['sucursal'] ?? '') ?>" data-branches="<?= e(json_encode($listaSucursales, JSON_UNESCAPED_UNICODE)) ?>" title="Exportar Control Diario">
                                <i class="fa-solid fa-file-pdf text-danger"></i>
                            </button>

                            <a href="index.php?view=ventas-historial" class="btn btn-outline-dark bg-white rounded-3 shadow-sm px-3 py-2 flex-fill d-flex align-items-center justify-content-center border-0" style="border: 1px solid #dee2e6 !important;" title="Limpiar Filtros">
                                <i class="fa-solid fa-rotate-left"></i>
                            </a>
                        </div>

                    </div>
                </div>
            </form>
    </div>

    <section class="row g-2 mb-3" aria-label="Cobros por medio de pago">
        <?php foreach ($ingresosPorMetodo as $metodo => $monto): ?>
        <div class="col-6 col-lg-3">
            <div class="app-panel h-100 p-3">
                <div class="small text-muted fw-semibold"><?= e($metodo) ?></div>
                <strong class="text-dark text-break">L. <?= \App\Support\View::money($monto) ?></strong>
            </div>
        </div>
        <?php endforeach; ?>
    </section>

    <div class="card app-panel overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 mobile-card-table history-main-table">
                <thead class="bg-dark text-white text-uppercase small">
                    <tr>
                        <th class="ps-4 py-3" style="width: 80px;">ID</th>
                        <th style="width: 150px;">Origen</th>
                        <th>Fecha y Hora</th>
                        <th>Cliente / Sucursal</th>
                        <th>Productos</th>
                        <th class="text-end pe-4">Monto Final</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    <?php if(!empty($ventas)): ?>
                        <?php foreach($ventas as $v): ?>
                        <tr>
                            <td class="ps-4" data-label="ID">
                                <span class="badge bg-dark px-2 py-2 rounded-2 shadow-sm">#<?= $v['id_pedido'] ?></span>
                            </td>
                            
                            <td data-label="Origen">
                                <?php if($v['tipo'] == 'Pedido Especial'): ?>
                                    <small class="d-block text-primary fw-bold text-uppercase" style="font-size: 0.65rem;">Reserva</small>
                                    <span class="text-dark fw-medium"><i class="fa-solid fa-calendar-check text-primary me-1"></i> Pedido</span>
                                <?php else: ?>
                                    <small class="d-block text-info fw-bold text-uppercase" style="font-size: 0.65rem;">Mostrador</small>
                                    <span class="text-dark fw-medium"><i class="fa-solid fa-cash-register text-info me-1"></i> Venta</span>
                                <?php endif; ?>
                            </td>
                            
                            <td data-label="Fecha y hora">
                                <div class="fw-bold text-dark"><?= date('d/m/Y', strtotime($v['fecha_registro'])) ?></div>
                                <div class="text-muted small"><i class="fa-regular fa-clock me-1"></i><?= date('g:i a', strtotime($v['fecha_registro'])) ?></div>
                            </td>
                            
                            <td data-label="Cliente / Sucursal">
                                <div class="fw-bold text-dark text-truncate" style="max-width: 150px;">
                                    <?= !empty($v['cliente']) ? htmlspecialchars($v['cliente']) : 'Público General' ?>
                                </div>
                                <div class="small text-muted">
                                    <i class="fa-solid fa-store me-1 text-primary"></i><?= e($v['nombre_sucursal']) ?>
                                </div>
                            </td>

                            <td data-label="Productos">
                                <div class="history-products small text-muted"><?= e($v['productos']) ?></div>
                            </td>
                            
                            <td class="text-end pe-4" data-label="Monto final">
                                <span class="fw-bold text-dark font-monospace fs-5">
                                    L. <?= \App\Support\View::money($v['total_pedido']) ?>
                                </span>
                                <?php if ($v['tipo'] === 'Venta Directa'): ?>
                                <button class="btn btn-sm btn-outline-secondary mt-1 d-block ms-md-auto" type="button" data-sale-reprint="<?= (int) $v['id_pedido'] ?>">
                                    <i class="fa-solid fa-print me-1" aria-hidden="true"></i>Reimprimir ticket
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fs-1 d-block mb-3 opacity-25"></i>
                                No se encontraron registros para la fecha o filtros seleccionados.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php include __DIR__ . '/partials/payment-receipt-history.php'; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25"></script>
<script src="js/views/historial.js"></script>

<link rel="stylesheet" href="css/views/historial.css?v=<?= filemtime(__DIR__ . '/../../public/css/views/historial.css') ?>">
