<?php
declare(strict_types=1);

namespace App\Services;

use App\Http\Validator;
use PDO;
use Throwable;

final class CashExpenseService
{
    public const REASONS = ['Pago a Proveedores', 'Gastos de Insumos', 'Pagos a Terceros'];

    public function __construct(private PDO $db) {}

    public function record(int $branchId, int $userId, array $input): void
    {
        $amount = Validator::intRange($input['monto_merma'] ?? null, 'monto', 1, 1000000);
        $reason = Validator::enum($input['motivo_merma'] ?? '', self::REASONS, 'motivo');
        $description = Validator::text($input['descripcion_merma'] ?? '', 'descripción', 500, false);

        $this->db->beginTransaction();
        try {
            $cashId = (new CashDrawerSession($this->db))->forCashMovement($branchId);
            $statement = $this->db->prepare(
                'INSERT INTO mermas_caja (monto, motivo, descripcion, id_sucursal, id_usuario, id_caja)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([$amount, $reason, $description, $branchId, $userId, $cashId]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
