<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\StartStep;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Enums\StartStepStatus;

/**
 * One step of an agent's start: how far it is, and since when.
 */
final class StartProgressData extends JournalData
{
    public function __construct(
        public readonly StartStep $step,
        public readonly StartStepStatus $status,
        public readonly CarbonImmutable $changedAt,
    ) {}

    /**
     * The step that has the status from now on.
     */
    public static function startingNow(StartStep $step, StartStepStatus $status): self
    {
        return new self($step, $status, CarbonImmutable::now());
    }

    /**
     * The step moved to the status; one that has it already keeps since when.
     */
    public function movedTo(StartStepStatus $status): self
    {
        if ($this->status->is($status)) {
            return $this;
        }

        return self::startingNow($this->step, $status);
    }
}
