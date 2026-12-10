<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Setups;

use App\Deprecated\Setups\Commands\CompleteSetup\CompleteSetupCommand;
use App\Deprecated\Setups\Commands\DismissSetup\DismissSetupCommand;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Commands\OpenSetup\OpenSetupCommand;
use App\Deprecated\Setups\Enums\SetupStatus;
use App\Deprecated\Setups\Exceptions\SetupRefused;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\WelcomeSetup;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner opens a run they set aside, at the step it held; a finished run or an older revision is refused.
 */
#[TestsCommand(OpenSetupCommand::class)]
final class OpenSetupTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_run_set_aside_opens_again_at_the_step_it_held(): void
    {
        $run = $this->journal->welcomeRunAt('ready');
        $this->journal->asOwner(new DismissSetupCommand($run->id, $run->revision));

        $this->journal->asOwner(new OpenSetupCommand($run->id, $run->revision + 1));

        $run->refresh();
        $this->assertSame([SetupStatus::Open, 'ready', null], [$run->status, $run->step_key, $run->dismissed_at]);
    }

    public function test_a_finished_run_is_refused(): void
    {
        $run = $this->journal->welcomeRunAt('ready');
        $this->journal->asOwner(new CompleteSetupCommand($run->id, $run->revision));

        $this->expectException(SetupRefused::class);

        $this->journal->asOwner(new OpenSetupCommand($run->id, $run->revision + 1));
    }

    public function test_an_older_revision_is_refused(): void
    {
        $run = $this->offeredRun();
        $this->journal->asOwner(new DismissSetupCommand($run->id, 1));

        $this->expectException(SetupRefused::class);

        $this->journal->asOwner(new OpenSetupCommand($run->id, 1));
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
