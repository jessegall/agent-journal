<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Accounts;

use App\Deprecated\Accounts\Commands\RenameAccount\RenameAccountCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner gives an account another label, and each rename counts up its name revision; an agent may not.
 */
#[TestsCommand(RenameAccountCommand::class)]
final class RenameAccountTest extends TestCase
{
    use RefreshHookDatabase;

    private const string LABEL = 'Personal';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->account('Work');
    }

    public function test_the_account_takes_the_new_label_and_a_new_name_revision(): void
    {
        $work = $this->journal->accountCalled('Work');
        $revision = $work->name_revision;

        $this->journal->asOwner(new RenameAccountCommand($work->id, self::LABEL));

        $work->refresh();
        $this->assertSame(self::LABEL, $work->label);
        $this->assertSame($revision + 1, $work->name_revision);
    }
}
