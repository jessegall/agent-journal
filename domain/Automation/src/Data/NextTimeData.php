<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;

/**
 * One time ahead, and whether the clock shows another hour then than the one that was chosen, as summer time starts.
 */
final class NextTimeData extends JournalData
{
    public function __construct(public readonly string $at, public readonly bool $isMoved) {}

    /**
     * The time as the trigger comes to it.
     */
    public static function ofTime(CarbonImmutable $time, TimeTriggerData $trigger): self
    {
        return new self($time->toIso8601ZuluString(), $trigger->isMovedAt($time));
    }
}
