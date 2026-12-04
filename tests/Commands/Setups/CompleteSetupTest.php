<?php

declare(strict_types=1);

namespace Tests\Commands\Setups;

use App\Setups\Commands\ChooseSetupAction\ChooseSetupActionCommand;
use App\Setups\Commands\CompleteSetup\CompleteSetupCommand;
use App\Setups\Commands\OfferSetups\OfferSetupsCommand;
use App\Setups\Enums\SetupStatus;
use App\Setups\Exceptions\SetupRefused;
use App\Setups\Models\SetupRun;
use App\Setups\WelcomeSetup;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner finishes a setup from its last step; finishing from an earlier step is refused.
 */
#[TestsCommand(CompleteSetupCommand::class)]
final class CompleteSetupTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_setup_is_finished_from_its_last_step(): void
    {
        $run = $this->offeredRun();
        $this->journal->asOwner(new ChooseSetupActionCommand($run->id, 1, 'continue'));

        $this->journal->asOwner(new CompleteSetupCommand($run->id, 2));

        $run->refresh();
        $this->assertSame(SetupStatus::Completed, $run->status);
        $this->assertNotNull($run->completed_at);
    }

    public function test_finishing_from_an_earlier_step_is_refused(): void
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
        $this->journal->owner()->asOwner(new OfferSetupsCommand());

        return SetupRun::query()->acrossActors()->where('setup_key', WelcomeSetup::KEY)->firstOrFail();
    }
}
