<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\SetStartDefaults\SetStartDefaultsCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner sets the model and effort an account's new agents start at and which account of its driver starts them
 * by default; one account of a driver is the default at a time.
 */
#[TestsCommand(SetStartDefaultsCommand::class)]
final class SetStartDefaultsTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_an_account_keeps_its_start_model_and_effort(): void
    {
        $work = $this->journal->createAccount('Work');

        $this->journal->asOwner(new SetStartDefaultsCommand($work->id, 'opus', 'high', false));

        $work->refresh();
        $this->assertSame('opus', $work->start_model);
        $this->assertSame('high', $work->start_effort);
        $this->assertFalse($work->is_start_default);
    }

    public function test_a_new_default_replaces_the_old_one_which_keeps_its_settings(): void
    {
        $work = $this->journal->createAccount('Work');
        $home = $this->journal->createAccount('Home');
        $this->journal->asOwner(new SetStartDefaultsCommand($work->id, 'opus', 'high', true));

        $this->journal->asOwner(new SetStartDefaultsCommand($home->id, null, null, true));

        $this->assertTrue($home->refresh()->is_start_default);
        $work->refresh();
        $this->assertFalse($work->is_start_default);
        $this->assertSame('opus', $work->start_model);
    }
}
