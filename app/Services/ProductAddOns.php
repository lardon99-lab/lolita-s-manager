<?php
declare(strict_types=1);

namespace App\Services;

use App\Http\Validator;
use InvalidArgumentException;

final class ProductAddOns
{
    public const CODE = 'product_add_ons';
    public const NAME = 'Adicionales';

    public const CAKE_TARIFF = [
        'Topper o nombre' => [60, 60],
        'Impresión comestible de una hoja' => [75, 75],
        'Drip dorado (chorreado) a medio pastel' => [65, 65],
        'Perlas de azúcar' => [100, 120],
        'Chocolate o flores' => [100, 100],
        'Impresión comestible de dos hojas' => [130, 130],
        'Drip dorado (chorreado) pastel completo' => [150, 150],
        'Macarons (paquete de 4 unidades)' => [150, 150],
        'Bolas de Durapak (6 unidades)' => [50, 50],
        'Bolas de Durapak (12 unidades)' => [80, 80],
    ];

    public static function supports(string $productType): bool
    {
        return in_array($productType, ['pastel', 'panaderia'], true);
    }

    public static function nameKey(string $name): string
    {
        $lowercase = mb_strtolower($name);
        $unaccented = strtr($lowercase, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        return preg_replace('/\p{Mn}+/u', '', $unaccented) ?? $unaccented;
    }

    public static function validateOption(array $option, string $productType): array
    {
        if (!is_string($option['nombre'] ?? null)) {
            throw new InvalidArgumentException('Ingresa un nombre válido para el adicional.');
        }
        $name = Validator::singleLineText($option['nombre'], 'nombre del adicional', 80);
        $price = Validator::intRange($option['recargo'] ?? null, "recargo de {$name}", 0, 1000000);

        if ($productType === 'pastel') {
            foreach (self::CAKE_TARIFF as $preset => [$minimum, $maximum]) {
                if (self::nameKey($name) !== self::nameKey($preset)) continue;
                if ($price < $minimum || $price > $maximum) {
                    $allowed = $minimum === $maximum ? "L. {$minimum}" : "entre L. {$minimum} y L. {$maximum}";
                    throw new InvalidArgumentException("El precio de {$preset} debe ser {$allowed}.");
                }
                $name = $preset;
                break;
            }
        }

        return ['nombre' => $name, 'recargo' => $price, 'predeterminada' => false];
    }
}
