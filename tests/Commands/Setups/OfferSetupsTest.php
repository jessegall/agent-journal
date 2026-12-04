<?php

declare(strict_types=1);

namespace Tests\Commands\Setups;

use App\Setups\Commands\OfferSetups\OfferSetupsCommand;
use App\Setups\Enums\SetupStatus;
use App\Setups\Models\SetupRun;
use App\Setups\WelcomeSetup;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner is offered each setup once, at its first step; offering again keeps the run it has.
 */
#[TestsCommand(OfferSetupsCommand::class)]
final class OfferSetupsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_owner_is_offered_the_welcome_setup_once_at_its_first_step(): void
    {
        $run = $this->offeredRun();
        $this->journal->asOwner(new OfferSetupsCommand());

        $this->assertSame(1, SetupRun::query()->acrossActors()->count());
        $this->assertSame([SetupStatus::Open, 'welcome', 1], [$run->status, $run->step_key, $run->revision]);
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
