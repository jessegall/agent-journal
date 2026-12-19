<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Rules\Enums\RuleStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a rule; a field left out is not changed.
 */
final class UpdateRuleData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(2000)]
        public readonly string|Optional $text = new Optional(),
        public readonly RuleStatus|Optional $status = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $text = new Optional(),
        RuleStatus|Optional $status = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value with only its status given.
     */
    public static function fromRuleStatus(RuleStatus $status): self
    {
        return self::new(status: $status);
    }
}
