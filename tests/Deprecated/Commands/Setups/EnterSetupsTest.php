<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Setups;

use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Enums\SetupStatus;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\WelcomeSetup;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(EnterSetupsCommand::class)]
final class EnterSetupsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_first_entry_offers_the_welcome_and_returns_its_open_run(): void
    {
        $this->journal->owner();

        $entry = $this->journal->asOwner(new EnterSetupsCommand())->get();

        $welcome = SetupRun::query()->acrossActors()->where('setup_key', WelcomeSetup::KEY)->sole();
        $this->assertSame([$welcome->id], $entry->openRunIds);
    }

    public function test_a_second_entry_offers_the_welcome_only_once_at_its_first_step(): void
    {
        $this->journal->owner()->asOwner(new EnterSetupsCommand());
        $this->journal->asOwner(new EnterSetupsCommand());

        $run = SetupRun::query()->acrossActors()->where('setup_key', WelcomeSetup::KEY)->sole();
        $this->assertSame([SetupStatus::Open, 'welcome', 1], [$run->status, $run->step_key, $run->revision]);
    }

    public function test_setups_set_aside_keep_the_entry_quiet(): void
    {
        $this->journal->owner()->setupsSetAside();

        $this->assertFalse($this->journal->asOwner(new EnterSetupsCommand())->get()->hasOpenRun());
    }
}
