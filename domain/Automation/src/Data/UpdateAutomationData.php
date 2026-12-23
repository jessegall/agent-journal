<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * An automation as its form sends it back, with the version the form was opened on.
 */
final class UpdateAutomationData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $title,
        public readonly TimeTriggerData $trigger,
        #[ChildValue]
        public readonly ChosenActionData $action,
        #[Min(1)]
        public readonly int $version,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $title, TimeTriggerData $trigger, ChosenActionData $action, int $version): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
