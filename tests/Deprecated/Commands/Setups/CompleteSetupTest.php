<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Setups;

use App\Deprecated\Setups\Commands\CompleteSetup\CompleteSetupCommand;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Enums\SetupStatus;
use App\Deprecated\Setups\Exceptions\SetupRefused;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\WelcomeSetup;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner finishes a setup from its last step; finishing from an earlier step is refused.
 */
#[TestsCommand(CompleteSetupCommand::class)]
final class CompleteSetupTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_setup_is_finished_from_its_last_step(): void
    {
        $run = $this->journal->welcomeRunAt('ready');

        $this->journal->asOwner(new CompleteSetupCommand($run->id, $run->revision));

        $run->refresh();
        $this->assertSame(SetupStatus::Completed, $run->status);
        $this->assertNotNull($run->completed_at);
    }

    public function test_finishing_from_a_previous_step_is_refused(): void
    {
        $run = $this->offeredRun();

        $this->expectException(SetupRefused::class);

        $this->journal->asOwner(new CompleteSetupCommand($run->id, 1));
    }

    /**
     * The owner's welcome run, as the Setups list offers it.
     */
    private function offeredRun(): SetupRun
    {
        $this->journal->owner()->asOwner(new EnterSetupsCommand());

        return SetupRun::query()->acrossActors()->where('setup_key', WelcomeSetup::KEY)->firstOrFail();
    }
}
