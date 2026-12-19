<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Scripts\Attributes\ReadableScript;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a script; a field left out is not changed.
 */
final class UpdateScriptData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(20000), ReadableScript]
        public readonly string|Optional $source = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string|Optional $name = new Optional(), string|Optional $source = new Optional()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
