<?php

declare(strict_types=1);

namespace Tests\Commands\Setups;

use App\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Setups\Models\SetupRun;
use App\Setups\WelcomeSetup;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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

    public function test_setups_set_aside_keep_the_entry_quiet(): void
    {
        $this->journal->owner()->setupsSetAside();

        $this->assertFalse($this->journal->asOwner(new EnterSetupsCommand())->get()->hasOpenRun());
    }
}
