<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Support\Seeding\TestJournal;
use Tests\TestCase;

/**
 * An account the journal adds is found by its label on the driver it names; a label is added once and an unknown one is
 * refused by its name.
 */
#[TestsMachinery(TestJournal::class)]
final class JournalAccountsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_account_is_found_by_its_label_on_its_driver(): void
    {
        $account = $this->journal->owner()->account('Work', 'codex')->accountCalled('Work');

        $this->assertSame(['Work', 'codex'], [$account->label, $account->driver]);
    }

    public function test_a_label_added_twice_is_refused(): void
    {
        $this->journal->owner()->account('Work');

        $this->expectExceptionObject(FixtureRefused::occupiedAlias('Work', 'account'));
        $this->journal->account('Work');
    }

    public function test_an_account_the_test_did_not_add_is_refused(): void
    {
        $this->expectExceptionObject(FixtureRefused::missingAlias('account', 'Nobody', 'The journal'));
        $this->journal->owner()->accountCalled('Nobody');
    }
}
