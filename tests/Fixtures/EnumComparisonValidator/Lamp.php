<?php

declare(strict_types=1);

namespace Tests\Fixtures\EnumComparisonValidator;

final class Lamp
{
    public const string BRAND = 'brand';

    public function isLit(Shade $shade, string $brand): bool
    {
        $isDark = $shade === Shade::Dark;
        $isPale = Shade::Pale !== $shade;
        $isEither = in_array($shade, [Shade::Dark, Shade::Pale], true);
        $isOwnBrand = $brand === self::BRAND;

        return $isDark && $isPale && $isEither && $isOwnBrand && $shade->is(Shade::Dark);
    }
}
