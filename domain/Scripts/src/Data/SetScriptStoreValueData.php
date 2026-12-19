<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The value a store of a script gets, by the name it is kept as.
 */
final class SetScriptStoreValueData extends CommandData
{
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        public readonly StoreValueData $value,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $name, StoreValueData $value): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
