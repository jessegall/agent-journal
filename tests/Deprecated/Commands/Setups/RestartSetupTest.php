<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Setups;

use App\Deprecated\Setups\Commands\CompleteSetup\CompleteSetupCommand;
use App\Deprecated\Setups\Commands\RestartSetup\RestartSetupCommand;
use App\Deprecated\Setups\Enums\SetupStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner starts a setup over from its first step, keeping when it last finished.
 */
#[TestsCommand(RestartSetupCommand::class)]
final class RestartSetupTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_finished_run_starts_over_and_keeps_when_it_finished(): void
    {
        $run = $this->journal->welcomeRunAt('ready');
        $this->journal->asOwner(new CompleteSetupCommand($run->id, $run->revision));

        $this->journal->asOwner(new RestartSetupCommand($run->id, $run->revision + 1));

        $run->refresh();
        $this->assertSame([SetupStatus::Open, 'welcome', 2], [$run->status, $run->step_key, $run->generation]);
        $this->assertNotNull($run->completed_at);
        $this->assertNotNull($run->restarted_at);
    }
}
