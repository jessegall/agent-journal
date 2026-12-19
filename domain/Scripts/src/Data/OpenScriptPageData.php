<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * The address of the page a script opens for the user.
 */
final class OpenScriptPageData extends CommandData
{
    public function __construct(
        #[Filled]
        public readonly string $address,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $address): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
