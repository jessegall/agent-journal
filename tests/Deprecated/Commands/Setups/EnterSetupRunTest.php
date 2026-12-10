<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Setups;

use App\Deprecated\Setups\Commands\EnterSetupRun\EnterSetupRunCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Entering a step of a setup run moves the run to that step as its next revision.
 */
#[TestsCommand(EnterSetupRunCommand::class)]
final class EnterSetupRunTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_run_moves_to_the_step(): void
    {
        $run = $this->journal->welcomeRunAt('welcome');

        $this->journal->asOwner(new EnterSetupRunCommand($run->id, 'connect'));

        $run->refresh();
        $this->assertSame(['connect', 2], [$run->step_key, $run->revision]);
    }
}
