<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;

/**
 * Picks the time of an automation, and has the automation admit it, as the work of a command does.
 */
trait PicksOccurrences
{
    /**
     * The time of the automation, picked as it is now.
     */
    private static function occurrenceOf(AutomationResource $automation): OccurrenceData
    {
        return OccurrenceData::ofTime($automation->trigger->moment(), $automation->version);
    }

    /**
     * The run the automation admits for the occurrence.
     *
     * @param  string  $automationId
     * @param  OccurrenceData  $occurrence
     * @return Option<AutomationRun>
     */
    private function admit(string $automationId, OccurrenceData $occurrence): Option
    {
        $nextStart = CarbonImmutable::now()->addMinute();

        return $this->seedAsCommand(
            fn (): Option => $this->stored($automationId)->admit($occurrence, $nextStart),
        );
    }
}
