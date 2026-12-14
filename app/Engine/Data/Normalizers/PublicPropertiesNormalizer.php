<?php

declare(strict_types=1);

namespace App\Engine\Data\Normalizers;

use Override;
use Spatie\LaravelData\Normalizers\Normalizer;
use UnitEnum;

/**
 * A plain object hands a value class its public properties by name, so a Dto or a domain object is hydrated by Spatie
 * like an array, with no factory copying its fields.
 */
final class PublicPropertiesNormalizer implements Normalizer
{
    /**
     * @param  mixed  $value
     * @return array<string, mixed>|null
     */
    #[Override]
    public function normalize(mixed $value): array|null
    {
        if ($this->hasNoPublicPropertiesToRead($value)) {
            return null;
        }

        return get_object_vars($value);
    }

    /**
     * Whether the value is no object whose public properties can be read, such as a scalar or an enum case.
     *
     * @param  mixed  $value
     *
     * @phpstan-assert-if-false =object $value
     *
     * @return bool
     */
    private function hasNoPublicPropertiesToRead(mixed $value): bool
    {
        return ! is_object($value) || $value instanceof UnitEnum;
    }
}
