<?php
declare(strict_types=1);

namespace App\Http;

use App\Security\Auth;
use App\Security\Csrf;
use App\Services\CashDrawerSession;
use App\Services\CashExpenseService;
use App\Services\InventoryWasteService;
use App\Services\OperationsPageService;
use App\Services\SupplyWasteService;
use App\Support\Logger;
use InvalidArgumentException;
use PDO;
use Throwable;

final class OperationsController
{
    private OperationsPageService $pages;

    public function __construct(private PDO $db, private string $view)
    {
        $this->pages = new OperationsPageService($db);
    }

    public function page(array $query): array
    {
        $expense = $this->view === 'registrar-gasto';
        $branches = $this->pages->branches($this->permission());
        $branch = $query['sucursal'] ?? (count($branches) === 1 ? array_key_first($branches) : null);
        $branchId = $branch === null || $branch === '' ? null : Validator::positiveInt($branch, 'sucursal');
        if ($branchId !== null && !isset($branches[$branchId])) {
            http_response_code(403);
            throw new InvalidArgumentException('La sucursal seleccionada no está disponible.');
        }

        $kind = ($query['tipo'] ?? '') === 'insumo' ? 'insumo' : 'producto';
        $items = !$expense && $branchId !== null ? $this->pages->wasteOptions($branchId, $kind) : [];
        $cashBlock = $expense && $branchId !== null
            ? CashDrawerSession::movementBlockReason((new CashDrawerSession($this->db))->latest($branchId))
            : null;
        $flash = $_SESSION['operation_flash'][$this->view][$branchId] ?? null;
        unset($_SESSION['operation_flash'][$this->view][$branchId]);
        $selectedItem = filter_var($flash['input']['articulo'] ?? $query['articulo'] ?? null, FILTER_VALIDATE_INT);

        $token = null;
        if ($branchId !== null && ($expense ? $cashBlock === null : $items !== [])) {
            $token = bin2hex(random_bytes(24));
            $tokens = $_SESSION['operation_forms'][$this->view] ?? [];
            $tokens[$token] = $branchId;
            $_SESSION['operation_forms'][$this->view] = array_slice($tokens, -16, null, true);
        }

        return [
            'branches' => $branches, 'branchId' => $branchId, 'kind' => $kind,
            'items' => $items, 'selectedItem' => $items[$selectedItem] ?? null,
            'cashBlock' => $cashBlock, 'flash' => $flash, 'token' => $token,
            'reasons' => $expense ? CashExpenseService::REASONS : $this->wasteReasons($kind),
        ];
    }

    public function submit(array $input, bool $legacyExpense = false): void
    {
        Csrf::validateRequest();
        $expense = $this->view === 'registrar-gasto';
        $branchId = Validator::positiveInt(
            $input['sucursal'] ?? ($legacyExpense ? ($input['id_sucursal'] ?? $_SESSION['id_sucursal'] ?? null) : null),
            'sucursal'
        );
        Auth::requirePermission($this->permission(), $branchId);
        $kind = ($input['tipo'] ?? '') === 'insumo' ? 'insumo' : 'producto';
        $url = 'index.php?view=' . $this->view . '&sucursal=' . $branchId . ($expense ? '' : '&tipo=' . $kind);

        if (!$legacyExpense) {
            $token = $input['operation_token'] ?? null;
            if (!is_string($token) || ($_SESSION['operation_forms'][$this->view][$token] ?? null) !== $branchId) {
                $_SESSION['operation_flash'][$this->view][$branchId] ??= [
                    'type' => 'warning', 'message' => 'El formulario ya se procesó o caducó. Revisa el resultado antes de intentarlo de nuevo.',
                ];
                Response::redirect($url);
                return;
            }
            // PHP mantiene bloqueada la sesión durante la petición y evita consumir el mismo formulario dos veces.
            unset($_SESSION['operation_forms'][$this->view][$token]);
        }

        try {
            if (!isset($this->pages->branches($this->permission())[$branchId])) {
                throw new InvalidArgumentException('La sucursal seleccionada no está disponible.');
            }
            $userId = Validator::positiveInt($_SESSION['id_usuario'] ?? null, 'usuario');
            if ($expense) {
                (new CashExpenseService($this->db))->record($branchId, $userId, $input);
                $message = 'Gasto registrado en la jornada de caja.';
            } else {
                Validator::enum($input['tipo'] ?? '', ['producto', 'insumo'], 'tipo de inventario');
                $this->recordWaste($branchId, $userId, $kind, $input);
                $message = 'Merma registrada. El inventario se actualizó.';
            }
            $flash = ['type' => 'success', 'message' => $message];
        } catch (InvalidArgumentException $error) {
            $flash = ['type' => 'danger', 'message' => $error->getMessage(), 'input' => $this->previousInput($input)];
        } catch (Throwable $error) {
            Logger::error($error);
            $flash = ['type' => 'danger', 'message' => 'No se pudo guardar el registro.', 'input' => $this->previousInput($input)];
        }

        $_SESSION['operation_flash'][$this->view][$branchId] = $flash;
        Response::redirect($url);
    }

    private function recordWaste(int $branchId, int $userId, string $kind, array $input): void
    {
        $itemId = Validator::positiveInt($input['articulo'] ?? null, 'artículo');
        $quantity = Validator::positiveInt($input['cantidad'] ?? null, 'cantidad');
        $reason = Validator::enum($input['motivo'] ?? '', $this->wasteReasons($kind), 'motivo');
        if (!isset($this->pages->wasteOptions($branchId, $kind)[$itemId])) {
            throw new InvalidArgumentException('El artículo no tiene stock o no está disponible en esta sucursal.');
        }
        if ($kind === 'insumo') {
            (new SupplyWasteService($this->db))->record($branchId, $itemId, $userId, $quantity, $reason);
            return;
        }
        (new InventoryWasteService($this->db))->record($branchId, $userId, $quantity, $reason, $itemId);
    }

    private function permission(): string
    {
        return $this->view === 'registrar-gasto' ? 'cash.adjust' : 'inventory.waste';
    }

    private function wasteReasons(string $kind): array
    {
        return $kind === 'insumo' ? SupplyWasteService::REASONS : InventoryWasteService::REASONS;
    }

    private function previousInput(array $input): array
    {
        return array_map(
            static fn ($value): string => is_string($value) ? mb_substr($value, 0, 500) : '',
            array_intersect_key($input, array_flip(['articulo', 'cantidad', 'motivo', 'monto_merma', 'motivo_merma', 'descripcion_merma']))
        );
    }
}
