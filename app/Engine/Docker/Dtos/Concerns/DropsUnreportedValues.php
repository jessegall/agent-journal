<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos\Concerns;

use Override;

/**
 * Leaves out what Docker reports as null, such as the labels of a volume made without any, so the value takes its empty
 * default.
 */
trait DropsUnreportedValues
{
    /**
     * The values Docker reported.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    #[Override]
    public static function prepareForPipeline(array $properties): array
    {
        return array_filter($properties, self::isReported(...));
    }

    /**
     * Whether Docker reported a value.
     */
    private static function isReported(mixed $value): bool
    {
        return $value !== null;
    }
}
