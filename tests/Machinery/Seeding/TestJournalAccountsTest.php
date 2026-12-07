<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use App\Accounts\AccountList;
use App\Drivers\DriverKey;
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
final class TestJournalAccountsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_account_is_found_by_its_label_on_its_driver(): void
    {
        $account = $this->journal->owner()->createAccount('Work', 'codex');

        $this->assertSame(['Work', 'codex'], [$account->label, $account->driver->key]);
    }

    public function test_a_signed_in_account_has_its_login_and_a_selected_default_is_its_drivers_start_account(): void
    {
        $journal = $this->journal->owner()->account('Home')->account('Work')->signInAccount('Home')->signInAccount('Work');

        $this->assertSame('Home', $journal->service(AccountList::class)->startAccountOf(DriverKey::fromString('claude'))?->label);

        $journal->chooseStartDefault('Work');

        $this->assertSame('Work', $journal->service(AccountList::class)->startAccountOf(DriverKey::fromString('claude'))?->label);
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
