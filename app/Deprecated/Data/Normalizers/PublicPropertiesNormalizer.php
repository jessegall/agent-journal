<?php

declare(strict_types=1);

namespace App\Deprecated\Data\Normalizers;

use Spatie\LaravelData\Normalizers\Normalizer;
use UnitEnum;

/**
 * A plain object hands a value class its public properties by name, so a Dto or a domain object is hydrated by Spatie
 * like an array, with no factory copying its fields.
 *
 * @deprecated
 */
final class PublicPropertiesNormalizer implements Normalizer
{
    /**
     * @return array<string, mixed>|null
     */
    public function normalize(mixed $value): array|null
    {
        if ($this->hasNoPublicPropertiesToRead($value)) {
            return null;
        }

        return get_object_vars($value);
    }

    /** @phpstan-assert-if-false =object $value */
    private function hasNoPublicPropertiesToRead(mixed $value): bool
    {
        return ! is_object($value) || $value instanceof UnitEnum;
    }
}
