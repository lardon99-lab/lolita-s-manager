<?php
declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../Reports/CajaReporteTrait.php';
require_once __DIR__ . '/../Reports/PendientesReporteTrait.php';
require_once __DIR__ . '/../Reports/ReporteCajaPdfTrait.php';

use App\Http\Response;
use App\Http\Validator;
use App\Security\Auth;
use App\Security\Csrf;
use App\Security\OrderStatusPolicy;
use App\Services\AuditService;
use App\Services\CashDrawerSession;
use App\Services\PedidoService;
use App\Http\Input\PaymentReceiptInput;
use App\Services\PaymentRecorder;
use App\Services\ProductCustomizationService;
use App\Services\ProductDesignService;
use App\Services\OrderDesignStorage;

final class PedidoController
{
    use CajaReporteTrait;
    use PendientesReporteTrait;
    use ReporteCajaPdfTrait;

    private PDO $db;

    public function __construct()
    {
        $this->db = (new Database())->getConnection();
    }

    public function prepararFormulario(): array
    {
        Auth::requirePermission('orders.create');
        $productos = $this->db->query(
            "SELECT p.id_producto, p.nombre_producto, p.precio_base, p.tipo_producto, c.nombre_categoria,
                    GROUP_CONCAT(DISTINCT ps.id_sucursal ORDER BY ps.id_sucursal) AS branch_ids
             FROM productos p
             JOIN categorias c ON c.id_categoria = p.id_categoria
             JOIN producto_sucursales ps ON ps.id_producto = p.id_producto AND ps.estado = 'Activo'
             WHERE p.estado = 'Activo' AND c.estado = 'Activo' AND p.disponible_pedido = 1
             GROUP BY p.id_producto, p.nombre_producto, p.precio_base, p.tipo_producto, c.nombre_categoria
             ORDER BY p.nombre_producto"
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'productos' => $productos,
            'configuraciones' => (new ProductCustomizationService($this->db))->configurationsForProducts(array_column($productos, 'id_producto')),
            'configuraciones_diseno' => (new ProductDesignService($this->db))->configurationsForProducts(array_column($productos, 'id_producto')),
            'sucursales' => $this->branchesFor('orders.create'),
        ];
    }

    public function crear(): void
    {
        $json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
        (new PedidoService($this->db))->crear($_POST, $_FILES, $json);
    }

    public function obtenerDetalles(int|string $orderId): array
    {
        Auth::requirePermission('orders.view');
        $id = Validator::positiveInt($orderId, 'pedido');
        $params = [':id' => $id];
        $scope = $this->branchScope('o.id_sucursal', Auth::allowedBranches('orders.view'), $params, 'detail');
        $stmt = $this->db->prepare(
            "SELECT d.*, p.nombre_producto,
                    dd.id_diseno, dd.color_descripcion, dd.frase, dd.instrucciones,
                    dd.recargo_unitario AS recargo_diseno, dd.archivo_nombre_interno,
                    (SELECT GROUP_CONCAT(CONCAT(pdo.grupo_nombre, ': ', pdo.opcion_nombre,
                        CASE WHEN pdo.recargo_unitario > 0 THEN CONCAT(' (+ L. ',
                            FORMAT(pdo.recargo_unitario, IF(MOD(pdo.recargo_unitario, 1) = 0, 0, 2)), ')') ELSE '' END)
                        ORDER BY pdo.id_detalle_opcion SEPARATOR ' | ')
                     FROM pedido_detalle_opciones pdo WHERE pdo.id_detalle = d.id_detalle) AS opciones_personalizacion
             FROM pedido_detalles d
             JOIN pedidos o ON o.id_pedido = d.id_pedido
             JOIN productos p ON p.id_producto = d.id_producto
             LEFT JOIN pedido_detalle_diseno dd ON dd.id_detalle = d.id_detalle
             WHERE d.id_pedido = :id{$scope}
             ORDER BY d.id_detalle"
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function ticket(): void
    {
        Auth::requirePermission('orders.view');
        $id = Validator::positiveInt($_GET['id'] ?? null, 'pedido');
        $params = [':id' => $id];
        $scope = $this->branchScope('p.id_sucursal', Auth::allowedBranches('orders.view'), $params, 'ticket');
        $stmt = $this->db->prepare(
            "SELECT p.id_sucursal, s.nombre_sucursal, c.nombre_completo, p.fecha_entrega,
                    p.estado, p.total_pedido, p.monto_abonado, p.saldo_pendiente, p.observaciones_generales
             FROM pedidos p
             JOIN clientes c ON c.id_cliente = p.id_cliente
             JOIN sucursales s ON s.id_sucursal = p.id_sucursal
             WHERE p.id_pedido = :id{$scope}"
        );
        $stmt->execute($params);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) Response::json(['status' => 'error', 'message' => 'Ticket de pedido no disponible.'], 404);

        $products = [];
        foreach ($this->obtenerDetalles($id) as $detail) {
            $specifications = [];
            if (!empty($detail['opciones_personalizacion'])) $specifications[] = $detail['opciones_personalizacion'];
            foreach ([
                'color_descripcion' => 'Color',
                'frase' => 'Frase',
                'instrucciones' => 'Diseño',
                'detalles_personalizacion' => 'Nota',
            ] as $field => $label) {
                $value = trim((string) ($detail[$field] ?? ''));
                if ($value !== '') $specifications[] = $label . ': ' . $value;
            }
            if (!empty($detail['archivo_nombre_interno'])) $specifications[] = 'Diseño según referencia adjunta';
            $products[] = [
                'nombre' => $detail['nombre_producto'],
                'cantidad' => (int) $detail['cantidad'],
                'precio' => (string) $detail['precio_unitario'],
                'subtotal' => (string) $detail['subtotal'],
                'especificaciones' => $specifications,
            ];
        }

        Response::json(['status' => 'success', 'ticket' => [
            'id' => $id,
            'sucursal_id' => (int) $order['id_sucursal'],
            'sucursal' => $order['nombre_sucursal'],
            'cliente' => $order['nombre_completo'],
            'entrega' => date('d/m/Y h:i a', strtotime($order['fecha_entrega'])),
            'estado' => $order['estado'],
            'total' => (string) ($order['total_pedido'] ?? '0'),
            'abonado' => (string) ($order['monto_abonado'] ?? '0'),
            'saldo' => (string) ($order['saldo_pendiente'] ?? '0'),
            'observaciones' => $order['observaciones_generales'],
            'productos' => $products,
        ]]);
    }

    public function verDiseno(): void
    {
        Auth::requirePermission('orders.view');
        $designId = Validator::positiveInt($_GET['id'] ?? null, 'diseno');
        $params = [':id' => $designId];
        $scope = $this->branchScope('p.id_sucursal', Auth::allowedBranches('orders.view'), $params, 'design');
        $stmt = $this->db->prepare(
            "SELECT dd.archivo_nombre_interno, dd.archivo_mime
             FROM pedido_detalle_diseno dd
             JOIN pedido_detalles det ON det.id_detalle = dd.id_detalle
             JOIN pedidos p ON p.id_pedido = det.id_pedido
             WHERE dd.id_diseno = :id{$scope}"
        );
        $stmt->execute($params);
        $file = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$file || !$file['archivo_nombre_interno']) {
            http_response_code(404);
            exit('Referencia no encontrada.');
        }
        $path = (new OrderDesignStorage(dirname(__DIR__, 2) . '/storage/order-designs'))->path((string) $file['archivo_nombre_interno']);
        if (!is_file($path)) {
            http_response_code(404);
            exit('Referencia no encontrada.');
        }
        header('Content-Type: ' . $file['archivo_mime']);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="referencia-diseno"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function listarTodos(string $estado = 'Todos'): array
    {
        Auth::requirePermission('orders.view');
        $allowedStates = OrderStatusPolicy::filterStates();
        if (!in_array($estado, $allowedStates, true)) $estado = 'Todos';

        $conditions = [];
        $params = [];
        if ($estado !== 'Todos') {
            $conditions[] = 'p.estado = :estado';
            $params[':estado'] = $estado;
        }
        $scope = $this->branchScope('p.id_sucursal', Auth::allowedBranches('orders.view'), $params, 'list');
        if ($scope !== '') $conditions[] = substr($scope, 5);

        $sql = "SELECT p.*, c.nombre_completo AS nombre_cliente, c.telefono
                FROM pedidos p JOIN clientes c ON c.id_cliente = p.id_cliente";
        if ($conditions !== []) $sql .= ' WHERE ' . implode(' AND ', $conditions);
        $sql .= ' ORDER BY p.fecha_entrega ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function actualizarEstadoAjax(): void
    {
        $id = Validator::positiveInt($_POST['id'] ?? null, 'pedido');
        $newState = Validator::enum($_POST['nuevo_estado'] ?? '', [OrderStatusPolicy::FINISHED, OrderStatusPolicy::DELIVERED], 'estado');
        $settle = filter_var($_POST['liquidar'] ?? false, FILTER_VALIDATE_BOOL);
        $paymentMethod = Validator::enum($_POST['metodo_pago'] ?? 'Efectivo', ['Efectivo', 'Transferencia', 'Tarjeta', 'Otro'], 'metodo de pago');
        if ($settle && $newState !== OrderStatusPolicy::DELIVERED) {
            throw new InvalidArgumentException('Solo puedes liquidar el saldo al entregar el pedido.');
        }
        $payment = $settle ? PaymentReceiptInput::from($paymentMethod, $_POST) : null;

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare('SELECT id_sucursal, estado, saldo_pendiente FROM pedidos WHERE id_pedido = ? FOR UPDATE');
            $stmt->execute([$id]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$order) throw new InvalidArgumentException('El pedido no existe.');
            $currentState = (string) $order['estado'];
            $replaying = $payment !== null && $currentState === OrderStatusPolicy::DELIVERED;
            $transitionFrom = $replaying ? OrderStatusPolicy::FINISHED : $currentState;
            $requiredPermission = OrderStatusPolicy::requiredPermission($transitionFrom, $newState);
            $role = (int) ($_SESSION['id_rol'] ?? 0);
            if ($requiredPermission === null || !OrderStatusPolicy::roleCanTransition($role, $transitionFrom, $newState)) {
                throw new InvalidArgumentException('La transicion de estado no es valida.');
            }
            $branchId = (int) $order['id_sucursal'];
            Auth::requirePermission($requiredPermission, $branchId);
            $userId = (int) $_SESSION['id_usuario'];
            $payments = new PaymentRecorder($this->db);
            $receipt = $payment ? $payments->claim($payment, $branchId, $userId, 'pedido.entrega.' . $id, [$id]) : null;
            if ($replaying) {
                if (!isset($receipt['id_pago']) || $receipt['id_pedido'] !== $id) {
                    throw new InvalidArgumentException('El pedido ya fue entregado. Revisa el historial antes de intentar cobrar de nuevo.');
                }
                $this->db->commit();
                Response::json(['status' => 'success', 'message' => 'El pedido ya estaba entregado y el pago registrado.']);
            }

            $balance = (float) $order['saldo_pendiente'];
            if ($newState === 'Entregado' && $balance > 0 && !$settle) {
                throw new InvalidArgumentException('Debes liquidar el saldo antes de entregar el pedido.');
            }
            if ($settle && $balance <= 0) throw new InvalidArgumentException('El pedido no tiene saldo pendiente.');

            $cashId = null;
            if ($settle) {
                $payment?->assertAmount($balance);
                $cashId = $paymentMethod === 'Efectivo'
                    ? (new CashDrawerSession($this->db))->forCashMovement($branchId)
                    : null;
                $payments->recordOrderPayment($id, $userId, $balance, $paymentMethod, $payment, $receipt['id_comprobante'] ?? null, $cashId);
            }

            $updates = ['estado = :estado'];
            $params = [':estado' => $newState, ':id' => $id];
            if ($settle) {
                $updates[] = 'monto_abonado = monto_abonado + saldo_pendiente';
                $updates[] = 'saldo_pendiente = 0';
                $updates[] = "estado_pago = 'Pagado'";
            }
            if ($newState === 'Entregado') {
                $updates[] = 'fecha_entregado = :delivered_at';
                $params[':delivered_at'] = date('Y-m-d H:i:s');
            }
            $update = $this->db->prepare('UPDATE pedidos SET ' . implode(', ', $updates) . ' WHERE id_pedido = :id');
            $update->execute($params);

            (new AuditService($this->db))->record('order.status_changed', 'pedidos', $id, (int) $order['id_sucursal'], [
                'estado_anterior' => $currentState,
                'estado_nuevo' => $newState,
                'monto_liquidado' => $settle ? $balance : 0,
            ]);
            $this->db->commit();
            Response::json([
                'status' => 'success',
                'message' => 'Estado actualizado correctamente.',
                'sucursal_gaveta' => $cashId !== null ? $branchId : null,
            ]);
        } catch (InvalidArgumentException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            Response::json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            App\Support\Logger::error($e);
            Response::json(['status' => 'error', 'message' => 'No fue posible actualizar el pedido.'], 500);
        }
    }

    private function branchesFor(string $permission): array
    {
        $allowed = Auth::allowedBranches($permission);
        if ($allowed === null) {
            return $this->db->query("SELECT id_sucursal, nombre_sucursal FROM sucursales WHERE estado = 'Activa' ORDER BY nombre_sucursal")->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($allowed === []) return [];
        $holders = implode(',', array_fill(0, count($allowed), '?'));
        $stmt = $this->db->prepare("SELECT id_sucursal, nombre_sucursal FROM sucursales WHERE estado = 'Activa' AND id_sucursal IN ({$holders}) ORDER BY nombre_sucursal");
        $stmt->execute($allowed);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function branchScope(string $column, ?array $allowed, array &$params, string $prefix): string
    {
        if ($allowed === null) return '';
        if ($allowed === []) return ' AND 1 = 0';
        $holders = [];
        foreach ($allowed as $index => $branchId) {
            $key = ':' . $prefix . '_branch_' . $index;
            $holders[] = $key;
            $params[$key] = $branchId;
        }
        return ' AND ' . $column . ' IN (' . implode(',', $holders) . ')';
    }
}

if (isset($_GET['action'])) {
    Auth::requireLogin();
    $action = (string) $_GET['action'];
    if ($action === 'guardarMerma') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') Response::json(['status' => 'error', 'message' => 'Metodo no permitido.'], 405);
        (new \App\Http\OperationsController((new Database())->getConnection(), 'registrar-gasto'))->submit($_POST, true);
        exit;
    }
    $postActions = ['crear', 'actualizar_estado_ajax'];
    if (in_array($action, $postActions, true)) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') Response::json(['status' => 'error', 'message' => 'Metodo no permitido.'], 405);
        Csrf::validateRequest();
    }
    if ($action === 'ticket' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
        Response::json(['status' => 'error', 'message' => 'Metodo no permitido.'], 405);
    }

    $controller = new PedidoController();
    match ($action) {
        'crear' => $controller->crear(),
        'actualizar_estado_ajax' => $controller->actualizarEstadoAjax(),
        'reporte_pendientes' => $controller->generarReportePendientes(),
        'ver_diseno' => $controller->verDiseno(),
        'ticket' => $controller->ticket(),
        'exportarPdf' => $controller->descargarReportePDF($_GET),
        default => Response::json(['status' => 'error', 'message' => 'Accion no encontrada.'], 404),
    };
}
