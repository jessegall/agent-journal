<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Http\Data\DialogReferenceData;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Pages\AccountsIndexPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(AccountsIndexPage::class)]
final class AccountsIndexPageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_each_account_is_a_card_and_the_last_card_adds_one(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('accounts/Index')
            ->has('accounts', 1)
            ->where('accounts.0.name', 'Work')
            ->where('accounts.0.line', new CodexAccountProvider()->label())
            ->where('accounts.0.state', __('agents.account.signed_in'))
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

        $page = $this->withHeaders(['X-Inertia' => 'true'])->get('/accounts')->json();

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

    public function test_a_card_shows_the_tokens_of_this_week(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->dispatch(new RecordAccountUsageCommand($accountId, RecordAccountUsageData::new(4_100_000)));

        $used = trans_choice('agents.account.used_tokens', 4_100_000, ['count' => '4.1M']);

        $this->get('/accounts')->assertInertia(
            fn (AssertableInertia $page) => $page->where('accounts.0.weeklyTokens', $used),
        );
    }

    public function test_a_card_says_how_many_agents_are_on_the_account_and_names_those_at_work(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $agent = $this->agentOn($accountId);

        $this->agentOn($accountId);

        $none = trans_choice('agents.accounts.agents', 0, ['all' => 2]);
        $one = trans_choice('agents.accounts.agents', 1, ['all' => 2]);

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accounts.0.agents.line', $none)
            ->where('accounts.0.agents.working', []));

        $this->workInRun($agent, '1');

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accounts.0.agents.line', $one)
            ->has('accounts.0.agents.working', 1)
            ->where('accounts.0.agents.working.0.href', route('agents.show', $agent->id)));
    }

    public function test_an_account_without_agents_says_so(): void
    {
        $this->actor();

        $this->codexAccount('Work');

        $this->get('/accounts')->assertInertia(
            fn (AssertableInertia $page) => $page->where('accounts.0.agents.line', __('agents.accounts.no_agents')),
        );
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
     * Records the limits of the account, on the Plus subscription.
     */
    private function recordLimits(string $accountId, UsageLimitData ...$limits): void
    {
        $data = RecordUsageLimitsData::new(array_values($limits), 'plus');

        $this->dispatch(new RecordUsageLimitsCommand($accountId, $data));
    }
}
