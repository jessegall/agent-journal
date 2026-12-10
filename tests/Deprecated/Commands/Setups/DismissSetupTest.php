<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Setups;

use App\Deprecated\Setups\Commands\DismissSetup\DismissSetupCommand;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Enums\SetupStatus;
use App\Deprecated\Setups\Exceptions\SetupRefused;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\WelcomeSetup;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner sets an open run aside, keeping its step; a run that is not open is refused.
 */
#[TestsCommand(DismissSetupCommand::class)]
final class DismissSetupTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_run_is_set_aside_and_keeps_its_step(): void
    {
        $run = $this->offeredRun();

        $this->journal->asOwner(new DismissSetupCommand($run->id, 1));

        $run->refresh();
        $this->assertSame([SetupStatus::Dismissed, 'welcome'], [$run->status, $run->step_key]);
        $this->assertNotNull($run->dismissed_at);
    }

    public function test_a_run_set_aside_already_is_refused(): void
    {
        $run = $this->offeredRun();
        $this->journal->asOwner(new DismissSetupCommand($run->id, 1));

        $this->expectException(SetupRefused::class);

        $this->journal->asOwner(new DismissSetupCommand($run->id, 2));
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
