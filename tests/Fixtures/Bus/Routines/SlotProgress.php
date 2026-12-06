<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Routine;
use App\Bus\Routines\TimeoutAt;
use App\Bus\Routines\Timer;
use DateTimeImmutable;

final readonly class SlotProgress
{
    public function __construct(public SlotPlan $plan, public int $completed = 0) {}

    public function pause(): Timer|TimeoutAt
    {
        if ($this->plan->deadline === null) {
            return Routine::timer(1);
        }

        $deadline = new DateTimeImmutable($this->plan->deadline);
        $wait = Routine::await($this->isStillWaiting(...), 'slot-pending', $this->plan);

        return Routine::timeoutAt($deadline, $wait);
    }

    private function isStillWaiting(): bool
    {
        return $this->completed > 0;
    }

    public function afterPoll(): self
    {
        return clone ($this, ['completed' => $this->completed + 1]);
    }

    public function shouldPollAgain(): bool
    {
        return $this->completed < $this->plan->iterations;
    }
}
