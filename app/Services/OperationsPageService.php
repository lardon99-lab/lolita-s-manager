<?php
declare(strict_types=1);

namespace App\Services;

use App\Security\Auth;
use PDO;

final class OperationsPageService
{
    public function __construct(private PDO $db) {}

    public function branches(string $permission): array
    {
        $allowed = Auth::allowedBranches($permission);
        if ($allowed === []) return [];
        $sql = "SELECT id_sucursal, nombre_sucursal FROM sucursales WHERE estado = 'Activa'";
        if ($allowed !== null) {
            $sql .= ' AND id_sucursal IN (' . implode(',', array_fill(0, count($allowed), '?')) . ')';
        }
        $statement = $this->db->prepare($sql . ' ORDER BY nombre_sucursal');
        $statement->execute($allowed ?? []);
        return array_column($statement->fetchAll(PDO::FETCH_ASSOC), null, 'id_sucursal');
    }

    public function wasteOptions(int $branchId, string $kind): array
    {
        if ($kind === 'insumo') {
            $statement = $this->db->prepare(
                "SELECT i.id_insumo AS id, i.nombre AS name, '' AS category, FLOOR(ii.stock_actual) AS stock
                 FROM inventario_insumos ii JOIN insumos i ON i.id_insumo = ii.id_insumo
                 WHERE ii.id_sucursal = ? AND i.estado = 'Activo' AND ii.stock_actual >= 1 ORDER BY i.nombre"
            );
            $statement->execute([$branchId]);
            return array_column($statement->fetchAll(PDO::FETCH_ASSOC), null, 'id');
        }

        require_once dirname(__DIR__) . '/models/Producto.php';
        $options = [];
        foreach ((new \Producto($this->db))->obtenerPorSucursal($branchId) as $product) {
            if ($product['control_inventario'] !== 'producto') continue;
            // La merma usa el stock físico por lote, incluidos los lotes vencidos.
            $stock = (int) $product['stock_actual'] + (int) $product['stock_vencido'];
            if ($stock < 1) continue;
            $id = (int) $product['id_producto'];
            $options[$id] = [
                'id' => $id, 'name' => $product['nombre_producto'],
                'category' => $product['nombre_categoria'], 'stock' => $stock,
            ];
        }
        return $options;
    }
}
