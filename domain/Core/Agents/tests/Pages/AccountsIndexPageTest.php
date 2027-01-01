<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\RecordProviderBusy\RecordProviderBusyCommand;
use App\Engine\Drivers\Accounts\Commands\RecordRefusedSignIn\RecordRefusedSignInCommand;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Data\RecordProviderBusyData;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginFailure;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Enums\StateTone;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Pages\AccountsIndexPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AccountsIndexPage::class)]
final class AccountsIndexPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    #[WritesRecords('more agents than a test has time to start')]
    public function test_account_cards_do_not_count_the_agents_of_each_account(): void
    {
        $this->actor();
        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);

        DB::statement('set local session_replication_role = replica');
        DB::statement(<<<'SQL'
            insert into agents
            select (jsonb_populate_record(null::agents, to_jsonb(agents) || jsonb_build_object(
                'id', lpad(n::text, 26, 'e'), 'actor_id', lpad(n::text, 26, 'f'), 'number', 1000 + n
            ))).*
            from agents, generate_series(1, 600) as n where agents.id = ?
            SQL, [$agent->id]);
        DB::statement('set local session_replication_role = default');

        $queries = $this->queriesOn('agents', fn () => $this->get('/accounts')->assertOk());
        $counts = array_filter($queries, static fn (string $sql): bool => str_contains($sql, 'group by "account_id"'));

        $this->assertCount(0, $counts);
    }

    public function test_each_account_is_a_card_and_the_top_bar_adds_one(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('accounts/Index')
            ->has('accounts', 1)
            ->where('accounts.0.name', 'Work')
            ->where('accounts.0.line', new CodexAccountProvider()->label())
            ->where('accounts.0.signIn', null)
            ->where('accounts.0.busy', null)
            ->where('accounts.0.accountLimits', null)
            ->where('accounts.0.contextMenu.mark', MenuReferenceData::to(AccountMenu::class, $accountId)->mark)
            ->where('addAction.dialog.key', DialogReferenceData::to(AddAccountDialog::class)->key));

        $this->assertDialog('/accounts', DialogReferenceData::to(AddAccountDialog::class), fn (
            AssertableInertia $dialog,
        ) => $dialog
            ->has('dialog.form.providers', 2)
            ->where('dialog.logins', []));
    }

    public function test_the_cards_reload_at_most_once_in_ten_seconds_while_agents_work(): void
    {
        $this->actor();

        $page = $this->get('/accounts')->viewData('page');

        $this->assertSame(10_000, $page['liveProps']['accounts']['throttle']);
    }

    public function test_a_card_shows_the_subscription_and_how_much_of_each_limit_is_used(): void
    {
        $this->actor();

        $this->recordLimits(
            $this->codexAccount('Work'),
            UsageLimitData::ofReport(300, 62, now()->addHours(2)->getTimestamp()),
            UsageLimitData::ofReport(10080, 31, now()->addDays(3)->getTimestamp()),
        );

        $provider = new CodexAccountProvider()->label();

        $line = __('agents.account.subscription_line', [
            'provider' => $provider,
            'subscription' => 'Plus',
        ]);

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accounts.0.line', $line)
            ->where('accounts.0.accountLimits.limits.0.label', trans_choice('core.usage.hours', 5))
            ->where('accounts.0.accountLimits.limits.0.percent', 62)
            ->has('accounts.0.accountLimits.limits.0.resetsAt')
            ->where('accounts.0.accountLimits.limits.1.label', trans_choice('core.usage.days', 7))
            ->where('accounts.0.accountLimits.limits.1.percent', 31));
    }

    public function test_nothing_is_used_of_a_limit_that_started_again_since_its_report(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $resetsAt = now()->addHour()->getTimestamp();

        $this->recordLimits($accountId, UsageLimitData::ofReport(300, 62, $resetsAt));

        $this->travel(2)->hours();

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accounts.0.accountLimits.limits.0.percent', 0)
            ->missing('accounts.0.accountLimits.limits.0.resetsAt'));
    }

    public function test_a_limit_of_one_model_is_named_after_it(): void
    {
        $this->actor();

        $this->recordLimits(
            $this->codexAccount('Work'),
            UsageLimitData::ofReport(10080, 63, now()->addDays(3)->getTimestamp(), new Some('Opus')),
        );

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accounts.0.accountLimits.limits.0.label', 'Opus'));
    }

    public function test_a_card_names_the_agents_at_work_on_the_account(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);

        $this->agentOn($accountId);

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accounts.0.agents.line', trans_choice('agents.accounts.at_work', 0))
            ->where('accounts.0.agents.working', []));

        $this->workInRun($agent, '1');

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('accounts.0.agents.working', 1)
            ->where('accounts.0.agents.working.0.href', route('agents.show', $agent->id)));
    }

    public function test_an_account_without_its_login_is_signed_out_and_offers_to_sign_in(): void
    {
        $this->actor();

        $accountId = $this->signedOutAccount();

        $this->assertSignInShown('signed_out', StateTone::Warn, 'sign_in', $accountId);
    }

    public function test_an_account_whose_sign_in_is_refused_offers_to_sign_in_again(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->dispatch(new RecordRefusedSignInCommand($accountId));

        $this->assertSignInShown('refused', StateTone::Danger, 'sign_in_again', $accountId);
    }

    public function test_a_running_sign_in_is_shown_and_can_be_continued(): void
    {
        $this->actor();

        $accountId = $this->signedOutAccount();

        $this->startSignInAgain($accountId);

        $this->assertSignInShown('signing_in', StateTone::Busy, 'continue', $accountId);

        $this->assertDialog('/accounts', DialogReferenceData::forRecord(AddAccountDialog::class, $accountId), fn (
            AssertableInertia $dialog,
        ) => $dialog->has('dialog.logins', 1)->where('dialog.form.accountId', $accountId));
    }

    #[TestWith([AccountLoginFailure::WrongCode, 'wrong_code'])]
    #[TestWith([AccountLoginFailure::Expired, 'expired'])]
    #[TestWith([null, 'failed'])]
    public function test_a_sign_in_that_failed_offers_to_try_again(AccountLoginFailure|null $type, string $state): void
    {
        $this->actor();

        $accountId = $this->signedOutAccount();
        $login = $this->startSignInAgain($accountId);

        $this->dispatch(new FinishAccountLoginCommand(
            $login->id,
            false,
            new Some('The provider said no.'),
            failureType: Option::fromValue($type),
        ));

        $this->assertSignInShown($state, StateTone::Danger, 'try_again', $accountId);

        $this->assertDialog('/accounts', DialogReferenceData::forRecord(AddAccountDialog::class, $accountId), fn (
            AssertableInertia $dialog,
        ) => $dialog->where('dialog.form.lastFailure', 'The provider said no.')->where('dialog.logins', []));
    }

    public function test_a_failed_sign_in_leaves_an_account_that_still_works_as_it_was(): void
    {
        $this->actor();

        $login = $this->startSignInAgain($this->codexAccount('Work'));

        $this->dispatch(new FinishAccountLoginCommand($login->id, false, new Some('No.')));

        $this->get('/accounts')->assertInertia(
            fn (AssertableInertia $page) => $page->where('accounts.0.signIn', null),
        );
    }

    public function test_signing_in_again_gives_the_account_the_new_login_under_its_own_name(): void
    {
        $this->actor();

        $accountId = $this->signedOutAccount();
        $login = $this->startSignInAgain($accountId);

        $this->app->make(LoginFileWriter::class)->write($login->id, new CodexAccountProvider(), '{"token":"a-new"}');

        $this->dispatch(new FinishAccountLoginCommand($login->id, true));

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('accounts', 1)
            ->where('accounts.0.name', 'Work')
            ->where('accounts.0.signIn', null));
    }

    public function test_a_busy_provider_shows_until_it_answers_or_too_long_passed(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $label = __('agents.account.provider_busy', ['provider' => new CodexAccountProvider()->mark()->label]);

        $this->recordBusy($accountId, isBusy: true);

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accounts.0.busy.label', $label));

        $this->recordBusy($accountId, isBusy: false);

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page->where('accounts.0.busy', null));

        $this->recordBusy($accountId, isBusy: true);
        $this->travel(6)->minutes();

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page->where('accounts.0.busy', null));
    }

    public function test_an_account_on_your_machine_is_yours_and_needs_no_sign_in(): void
    {
        $this->actor();

        $provider = new CodexAccountProvider();

        $data = CreateLocalAccountData::new($provider);

        $this->dispatch(new CreateLocalAccountCommand('01JAAAAAAAAAAAAAAAAAAAAAAB', $data));

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accounts.0.line', __('agents.account.local_line', ['provider' => $provider->label()]))
            ->where('accounts.0.audience', __('agents.account.audience.you'))
            ->where('accounts.0.signIn', null));
    }

    public function test_more_accounts_take_no_more_queries(): void
    {
        $this->actor();

        $this->codexAccount('Work');

        $tables = ['accounts', 'account_logins', 'agents', 'users'];
        $count = fn (): array => array_map(
            fn (string $table): int => count($this->queriesOn($table, fn () => $this->get('/accounts'))),
            $tables,
        );

        $one = $count();

        $this->signedOutAccount('Home');
        $this->codexAccount('Spare');

        $this->assertSame($one, $count());
    }

    public function test_signing_in_again_offers_only_the_driver_of_the_account_under_its_name(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $title = __('agents.add_account_dialog.of_account.title', ['label' => 'Work']);

        $this->assertDialog('/accounts', DialogReferenceData::forRecord(AddAccountDialog::class, $accountId), fn (
            AssertableInertia $dialog,
        ) => $dialog
            ->where('dialog.form.title', $title)
            ->where('dialog.form.isRenewal', true)
            ->has('dialog.form.providers', 1)
            ->where('dialog.form.providers.0.value', new CodexAccountProvider()->key()));
    }

    /**
     * An account whose login is gone, by its id.
     */
    private function signedOutAccount(string $label = 'Work'): string
    {
        $accountId = $this->codexAccount($label);

        $this->app->make(LoginFileWriter::class)->erase($accountId, new CodexAccountProvider());

        return $accountId;
    }

    /**
     * A sign-in to the account again, its driver not yet started.
     */
    private function startSignInAgain(string $accountId): AccountLoginResource
    {
        $data = StartAccountLoginData::new(new CodexAccountProvider(), new Some($accountId));

        return Queue::fakeFor(
            fn (): AccountLoginResource => $this->dispatch(new StartAccountLoginCommand($data)),
            [RunAccountLogin::class],
        );
    }

    /**
     * The first card shows the state with its button, which opens the dialog of the account.
     */
    private function assertSignInShown(string $state, StateTone $tone, string $button, string $accountId): void
    {
        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accounts.0.signIn.label', __("agents.account.sign_in.state.{$state}"))
            ->where('accounts.0.signIn.tone', $tone->value)
            ->where('accounts.0.signIn.action.label', __("agents.account.sign_in.button.{$button}"))
            ->where('accounts.0.signIn.action.dialog.recordId', $accountId));
    }

    /**
     * Records whether the provider of the account is busy.
     */
    private function recordBusy(string $accountId, bool $isBusy): void
    {
        $this->dispatch(new RecordProviderBusyCommand($accountId, RecordProviderBusyData::new($isBusy)));
    }

    /**
     * Records the limits of the account, on the Plus subscription.
     */
    private function recordLimits(string $accountId, UsageLimitData ...$limits): void
    {
        $data = RecordUsageLimitsData::new(array_values($limits), 'plus');

        $this->dispatch(new RecordUsageLimitsCommand($accountId, $data));
    }
}
