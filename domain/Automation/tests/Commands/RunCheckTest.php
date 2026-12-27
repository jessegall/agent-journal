<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Tests\Support\MakesAutomations;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RunCheckCommand::class)]
final class RunCheckTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_a_check_runs_once_at_a_time_for_its_owner_in_the_version_they_saw(): void
    {
        Queue::fake([PerformCheck::class]);

        $target = $this->deskOf($this->actor());
        $check = $this->automationOn(new CheckTriggerData($target, 'npm test', 0));

        $this->assertThrows(
            fn () => $this->dispatch(new RunCheckCommand($check->id, $check->version + 1)),
            AutomationRefused::class,
        );
        $this->assertThrows(
            fn () => $this->asActor(
                $this->newActor(),
                fn () => $this->dispatch(new RunCheckCommand($check->id, $check->version)),
            ),
            AuthorizationException::class,
        );

        Queue::assertNothingPushed();

        $this->dispatch(new RunCheckCommand($check->id, $check->version));
        $this->dispatch(new RunCheckCommand($check->id, $check->version));

        Queue::assertPushed(PerformCheck::class, 1);
    }
}
