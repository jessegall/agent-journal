<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Domain\Automation\Support\Timetable;

/**
 * The next times of a trigger; none once its last one is over.
 */
final class NextTimesData extends JournalData
{
    /**
     * How many times a form shows.
     */
    private const int SHOWN = 3;

    /**
     * @param  list<NextTimeData>  $times
     */
    public function __construct(public readonly array $times) {}

    /**
     * The times of the trigger that are still ahead.
     */
    public static function ofTrigger(TimeTriggerData $trigger): self
    {
        $times = new Timetable($trigger)->nextAfter(now(), self::SHOWN);

        return new self(array_map(NextTimeData::ofTime(?, $trigger), $times));
    }
}
