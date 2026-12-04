<?php

declare(strict_types=1);

namespace Tests\Commands\Setups;

use App\Setups\Commands\ChooseSetupAction\ChooseSetupActionCommand;
use App\Setups\Commands\CompleteSetup\CompleteSetupCommand;
use App\Setups\Commands\OfferSetups\OfferSetupsCommand;
use App\Setups\Commands\RestartSetup\RestartSetupCommand;
use App\Setups\Enums\SetupStatus;
use App\Setups\Models\SetupRun;
use App\Setups\WelcomeSetup;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner starts a setup over from its first step, keeping when it last finished.
 */
#[TestsCommand(RestartSetupCommand::class)]
final class RestartSetupTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_finished_run_starts_over_and_keeps_when_it_finished(): void
    {
        $run = $this->offeredRun();
        $this->journal->asOwner(new ChooseSetupActionCommand($run->id, 1, 'continue'));
        $this->journal->asOwner(new CompleteSetupCommand($run->id, 2));

        $this->journal->asOwner(new RestartSetupCommand($run->id, 3));

        $run->refresh();
        $this->assertSame([SetupStatus::Open, 'welcome', 2], [$run->status, $run->step_key, $run->generation]);
        $this->assertNotNull($run->completed_at);
        $this->assertNotNull($run->restarted_at);
    }

    /**
     * The owner's welcome run, as the Setups list offers it.
     */
    private function offeredRun(): SetupRun
    {
        $this->journal->owner()->asOwner(new OfferSetupsCommand());

        return SetupRun::query()->acrossActors()->where('setup_key', WelcomeSetup::KEY)->firstOrFail();
    }
}
