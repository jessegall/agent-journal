<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Records\Attributes\RecordReferenceText;
use Domain\Automation\Enums\Limit;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new automation is made with: its name, the record it stands in, when it runs, what it does and how
 * often at most.
 */
final class CreateAutomationData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $title,
        #[RecordReferenceText]
        public readonly string $place,
        public readonly TimeTriggerData $trigger,
        #[ChildValue]
        public readonly ChosenActionData $action,
        public readonly Limit $limit = Limit::None,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $title,
        string $place,
        TimeTriggerData $trigger,
        ChosenActionData $action,
        Limit $limit = Limit::None,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
