<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Accounts\AccountList;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Accounts\Resources\AccountResource;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Http\Resolvers\Accounts\LabelledAccountsResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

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

        $this->assertSame('Home', self::startAccountLabel($journal));

        $journal->chooseStartDefault('Work');

        $this->assertSame('Work', self::startAccountLabel($journal));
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

    /**
     * The label of the account a new Claude agent starts on.
     */
    private static function startAccountLabel(TestJournal $journal): string|null
    {
        $accounts = LabelledAccountsResolver::now()->resolve();
        $resources = array_map(static fn (Account $account) => $account->asResource(), $accounts);
        $claude = DriverKey::fromString('claude');
        $start = $journal->service(AccountList::class)->startAccountAmong($resources, $claude);

        return $start->map(static fn (AccountResource $account) => $account->label)->getOrElse(null);
    }
}
