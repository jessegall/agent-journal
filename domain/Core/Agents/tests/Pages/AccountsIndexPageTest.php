<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Data\DialogReferenceData;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Http\Pages\AccountsIndexPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Inertia\Testing\AssertableInertia;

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
            ->where('addAction.dialog.key', DialogReferenceData::to(AddAccountDialogData::class)->key)
            ->has('addAccount.providers', 2));
    }

    public function test_a_card_shows_the_subscription_and_how_much_of_each_limit_is_used(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');

        $this->recordLimits(
            $accountId,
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

    public function test_a_card_names_the_agents_at_work_and_the_tokens_of_this_week(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $working = $this->agentOn($accountId);

        $this->agentOn($accountId);

        $this->dispatch(
            new CreateDriverRunCommand(
                $working->actorId(),
                'chat',
                DriverRun::hashOf('token'),
                StreamJsonDriver::class,
                DriverRunType::Turn,
                workingFolder: None::create(),
            ),
        );

        $this->dispatch(new RecordAccountUsageCommand($accountId, RecordAccountUsageData::new(4_100_000)));

        $this->get('/accounts')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accounts.0.agents.label', trans_choice('agents.account.agent_count', 2, ['working' => 1]))
            ->where('accounts.0.agents.href', route('agents.account', $accountId))
            ->has('accounts.0.workingAgents', 1)
            ->where('accounts.0.workingAgents.0.label', $working->name)
            ->where(
                'accounts.0.weeklyTokens',
                trans_choice('agents.account.used_tokens', 4_100_000, ['count' => '4.1M']),
            ));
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
