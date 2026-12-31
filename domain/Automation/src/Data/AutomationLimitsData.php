<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How much the fields of an automation hold at most.
 */
#[TypeScript]
final class AutomationLimitsData extends JournalData
{
    public function __construct(
        public readonly int $title = CreateAutomationData::TITLE_LIMIT,
        public readonly int $phrase = SaidTriggerData::PHRASE_LIMIT,
        public readonly int $command = CheckTriggerData::COMMAND_LIMIT,
        public readonly int $hours = RepeatData::HOURS_LIMIT,
        public readonly int $minutes = RepeatData::MINUTES_LIMIT,
        public readonly int $minutesMinimum = RepeatData::MINUTES_MINIMUM,
    ) {}
}
