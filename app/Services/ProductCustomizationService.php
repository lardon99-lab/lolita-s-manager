<?php
declare(strict_types=1);

namespace App\Services;

use App\Http\Validator;
use App\Security\Auth;
use InvalidArgumentException;
use JsonException;
use PDO;
use Throwable;

final class ProductCustomizationService
{
    public function __construct(private PDO $db) {}

    public function configuration(int $productId, bool $requireManagement = true): array
    {
        if ($requireManagement) {
            Auth::requirePermission('products.manage');
            $this->requireProductAccess($productId);
        }

        $groups = $this->db->prepare(
            "SELECT g.id_grupo, g.codigo, g.nombre, pg.minimo_selecciones, pg.maximo_selecciones,
                    pg.selecciones_incluidas, pg.recargo_seleccion_extra
             FROM producto_personalizacion_grupos pg
             JOIN personalizacion_grupos g ON g.id_grupo = pg.id_grupo
             WHERE pg.id_producto = ? AND g.estado = 'Activo'
             ORDER BY pg.orden, g.nombre"
        );
        $groups->execute([$productId]);
        $result = [];
        $options = $this->db->prepare(
            "SELECT o.id_opcion, o.nombre, po.recargo, po.predeterminada
             FROM producto_personalizacion_opciones po
             JOIN personalizacion_opciones o ON o.id_opcion = po.id_opcion
             WHERE po.id_producto = ? AND o.id_grupo = ?
               AND po.estado = 'Activo' AND o.estado = 'Activo'
             ORDER BY po.orden, o.nombre"
        );
        foreach ($groups->fetchAll(PDO::FETCH_ASSOC) as $group) {
            $options->execute([$productId, $group['id_grupo']]);
            $group['opciones'] = $options->fetchAll(PDO::FETCH_ASSOC);
            $result[] = $group;
        }
        return $result;
    }

    public function configurationsForProducts(array $productIds): array
    {
        $result = [];
        foreach (array_values(array_unique(array_map('intval', $productIds))) as $productId) {
            if ($productId > 0) $result[$productId] = $this->configuration($productId, false);
        }
        return $result;
    }

    public function save(array $input): int
    {
        Auth::requirePermission('products.manage');
        $productId = Validator::positiveInt($input['id_producto'] ?? null, 'producto');
        $productType = $this->requireProductAccess($productId);
        try {
            $decoded = json_decode((string) ($input['configuracion'] ?? ''), true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('La configuracion del producto no es valida.');
        }
        if (!is_array($decoded) || count($decoded) > 10) {
            throw new InvalidArgumentException('La configuracion del producto no es valida.');
        }

        $configuration = $this->validateConfiguration($decoded, $productType);
        $startedTransaction = !$this->db->inTransaction();
        if ($startedTransaction) $this->db->beginTransaction();
        try {
            if (array_key_exists('recargo_diseno', $input)) {
                $designService = new ProductDesignService($this->db);
                $design = $designService->configuration($productId);
                if (!$design['permite_diseno']) throw new InvalidArgumentException('El producto no tiene diseño personalizado habilitado.');
                $design['recargo_diseno'] = $input['recargo_diseno'];
                $designService->save($productId, $design);
            }
            $this->db->prepare('DELETE FROM producto_personalizacion_opciones WHERE id_producto = ?')->execute([$productId]);
            $this->db->prepare('DELETE FROM producto_personalizacion_grupos WHERE id_producto = ?')->execute([$productId]);

            $groupUpsert = $this->db->prepare(
                "INSERT INTO personalizacion_grupos (codigo, nombre, estado) VALUES (?, ?, 'Activo')
                 ON DUPLICATE KEY UPDATE id_grupo = LAST_INSERT_ID(id_grupo),
                    codigo = COALESCE(VALUES(codigo), codigo), estado = 'Activo'"
            );
            $optionUpsert = $this->db->prepare(
                "INSERT INTO personalizacion_opciones (id_grupo, nombre, estado) VALUES (?, ?, 'Activo')
                 ON DUPLICATE KEY UPDATE id_opcion = LAST_INSERT_ID(id_opcion), estado = 'Activo'"
            );
            $productGroup = $this->db->prepare(
                'INSERT INTO producto_personalizacion_grupos
                 (id_producto, id_grupo, minimo_selecciones, maximo_selecciones, selecciones_incluidas, recargo_seleccion_extra, orden)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $productOption = $this->db->prepare(
                "INSERT INTO producto_personalizacion_opciones (id_producto, id_opcion, recargo, predeterminada, estado, orden) VALUES (?, ?, ?, ?, 'Activo', ?)"
            );

            foreach ($configuration as $groupOrder => $group) {
                $groupUpsert->execute([$group['codigo'], $group['nombre']]);
                $groupId = (int) $this->db->lastInsertId();
                $productGroup->execute([
                    $productId, $groupId, $group['minimo'], $group['maximo'],
                    $group['incluidas'], $group['recargo_extra'], $groupOrder,
                ]);
                foreach ($group['opciones'] as $optionOrder => $option) {
                    $optionUpsert->execute([$groupId, $option['nombre']]);
                    $optionId = (int) $this->db->lastInsertId();
                    $productOption->execute([$productId, $optionId, $option['recargo'], $option['predeterminada'] ? 1 : 0, $optionOrder]);
                }
            }

            if ($startedTransaction) $this->db->commit();
            return $productId;
        } catch (Throwable $error) {
            if ($startedTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function validateConfiguration(array $groups, string $productType): array
    {
        $result = [];
        $groupNames = [];
        $optionTotal = 0;
        foreach ($groups as $group) {
            if (!is_array($group)) throw new InvalidArgumentException('Uno de los grupos no es valido.');
            $code = trim((string) ($group['codigo'] ?? ''));
            $isAddOns = $code === ProductAddOns::CODE;
            if ($isAddOns && !ProductAddOns::supports($productType)) {
                throw new InvalidArgumentException('Los adicionales están disponibles para pasteles y panadería u otros.');
            }
            $name = $isAddOns ? ProductAddOns::NAME : Validator::text($group['nombre'] ?? '', 'grupo', 50);
            if ($code !== '' && !in_array($code, [
                'cake_flavor', 'cake_filling', 'cake_covering',
                'shake_fruit', 'shake_milk', 'drink_milk', 'drink_flavoring',
                ProductAddOns::CODE,
            ], true)) {
                throw new InvalidArgumentException('El tipo de grupo no es valido.');
            }
            $nameKey = mb_strtolower($name);
            if (isset($groupNames[$nameKey])) throw new InvalidArgumentException('No puedes repetir un grupo.');
            $groupNames[$nameKey] = true;

            $options = is_array($group['opciones'] ?? null) ? $group['opciones'] : [];
            if ($options === [] || count($options) > 25) throw new InvalidArgumentException("El grupo {$name} debe tener entre 1 y 25 opciones.");
            $optionTotal += count($options);
            if ($optionTotal > 50) throw new InvalidArgumentException('La configuracion excede el limite de opciones.');

            $maximum = $isAddOns ? count($options) : Validator::intRange($group['maximo'] ?? 1, "máximo de selecciones de {$name}", 1, count($options));
            $minimum = !$isAddOns && !empty($group['obligatorio']) ? 1 : 0;
            $included = $isAddOns ? 0 : Validator::intRange($group['selecciones_incluidas'] ?? 0, "selecciones incluidas de {$name}", 0, $maximum);
            $extraSurcharge = $isAddOns ? 0 : Validator::intRange($group['recargo_seleccion_extra'] ?? 0, 'recargo por selección adicional', 0, 1000000);
            $optionNames = [];
            $validatedOptions = [];
            $defaultCount = 0;
            foreach ($options as $option) {
                if (!is_array($option)) throw new InvalidArgumentException("Una opcion de {$name} no es valida.");
                $validated = $isAddOns ? ProductAddOns::validateOption($option, $productType) : [
                    'nombre' => Validator::text($option['nombre'] ?? '', 'opcion', 80),
                    'recargo' => Validator::intRange($option['recargo'] ?? 0, 'recargo', 0, 1000000),
                    'predeterminada' => !empty($option['predeterminada']),
                ];
                $optionKey = $isAddOns ? ProductAddOns::nameKey($validated['nombre']) : mb_strtolower($validated['nombre']);
                if (isset($optionNames[$optionKey])) throw new InvalidArgumentException("Hay opciones repetidas en {$name}.");
                $optionNames[$optionKey] = true;
                if ($validated['predeterminada']) $defaultCount++;
                $validatedOptions[] = $validated;
            }
            if ($defaultCount > $maximum) throw new InvalidArgumentException("El grupo {$name} tiene demasiadas opciones predeterminadas.");
            $result[] = [
                'codigo' => $code !== '' ? $code : null,
                'nombre' => $name,
                'minimo' => $minimum,
                'maximo' => $maximum,
                'incluidas' => $included,
                'recargo_extra' => $extraSurcharge,
                'opciones' => $validatedOptions,
            ];
        }
        return $result;
    }

    private function requireProductAccess(int $productId): string
    {
        $stmt = $this->db->prepare(
            "SELECT ps.id_sucursal, p.tipo_producto
             FROM producto_sucursales ps JOIN productos p ON p.id_producto = ps.id_producto
             WHERE ps.id_producto = ? AND ps.estado = 'Activo'"
        );
        $stmt->execute([$productId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $branches = array_map('intval', array_column($rows, 'id_sucursal'));
        $allowed = Auth::allowedBranches('products.manage');
        if ($branches === [] || ($allowed !== null && array_diff($branches, $allowed) !== [])) {
            throw new InvalidArgumentException('No puedes modificar este producto.');
        }
        return (string) $rows[0]['tipo_producto'];
    }
}
