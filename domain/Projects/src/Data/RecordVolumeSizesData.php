<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * How many bytes each volume holds, by its name.
 */
final class RecordVolumeSizesData extends CommandData
{
    /**
     * @param  array<string, int>  $sizes
     */
    public function __construct(
        #[Present]
        public readonly array $sizes,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  array<string, int>  $sizes
     * @return static
     */
    public static function new(array $sizes): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
