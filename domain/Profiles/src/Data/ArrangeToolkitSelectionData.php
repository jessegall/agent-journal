<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The order a user gave the toolkits of an image, from the top down.
 */
final class ArrangeToolkitSelectionData extends CommandData
{
    /**
     * @param  list<string>  $arrangement  the keys of the toolkits
     */
    public function __construct(
        #[Present, Max(200)]
        public readonly array $arrangement,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<string>  $arrangement
     * @return static
     */
    public static function new(array $arrangement): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
