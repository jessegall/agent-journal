<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\StartDueCheck\StartDueCheckCommand;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\StartsChecks;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartDueCheckCommand::class)]
final class StartDueCheckTest extends EngineTestCase
{
    use MakesAutomations;
    use StartsChecks;

    public function test_a_due_check_starts_once_until_its_result_is_in(): void
    {
        $check = $this->dueCheck();

        $this->dispatch(new StartDueCheckCommand($check->id));

        Queue::assertPushed(PerformCheck::class, 1);
    }

    public function test_a_check_that_is_not_due_does_not_start(): void
    {
        Queue::fake([PerformCheck::class]);

        $check = $this->automationOn(new CheckTriggerData($this->deskOf($this->actor()), 'npm test', 5));

        $this->dispatch(new StartDueCheckCommand($check->id));

        Queue::assertNothingPushed();
        $this->assertTrue($this->stored($check->id)->check_attempt->isEmpty());
    }
}
