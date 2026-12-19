<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new rule is made with.
 */
final class CreateRuleData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(2000)]
        public readonly string $text,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $text): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
