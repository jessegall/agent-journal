<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Jobs\StartDueChecks;
use Domain\Automation\Resources\AutomationResource;
use Illuminate\Support\Facades\Queue;

/**
 * Checks of automations that are due, whose jobs wait in the line.
 */
trait StartsChecks
{
    /**
     * A check that runs every five minutes, with its first attempt in the line.
     */
    private function dueCheck(): AutomationResource
    {
        Queue::fake([PerformCheck::class]);

        $trigger = new CheckTriggerData($this->deskOf($this->actor()), 'npm test', 5);
        $check = $this->automationOn($trigger);

        $this->travel(5)->minutes();

        $this->startDueChecks();

        return $check;
    }

    /**
     * The attempt the check is reserved for.
     */
    private function attemptOf(AutomationResource $check): string
    {
        return $this->stored($check->id)->check_attempt->get();
    }

    /**
     * Starts the checks that are due on the controlled clock.
     */
    private function startDueChecks(): void
    {
        $this->app->call([new StartDueChecks(), 'handle']);
    }
}
