<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Domain\Rules\Enums\RuleStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a rule; a field left out is not changed.
 */
final class UpdateRuleData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(2000)]
        public readonly string|Optional $text = new Optional(),
        public readonly RuleStatus|Optional $status = new Optional(),
    ) {}

    /**
     * The value with only its status given.
     */
    public static function fromRuleStatus(RuleStatus $status): self
    {
        return self::from(['status' => $status]);
    }
}
