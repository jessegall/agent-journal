<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Turns;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Commands\RecordRefusedSignIn\RecordRefusedSignInCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\UsesUpAccounts;
use Domain\Core\Agents\Turns\UsedUpAccountSwitcher;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(UsedUpAccountSwitcher::class)]
final class UsedUpAccountSwitcherTest extends EngineTestCase
{
    use SeedsAccounts;
    use UsesUpAccounts;

    public function test_an_agent_goes_to_another_account_of_its_driver_only_once_its_own_is_used_up(): void
    {
        $this->actor();
        $spare = $this->codexAccount('Spare');
        $own = $this->codexAccount('Own');
        $agent = Agent::query()->findOrFail($this->agentOn($own)->id);

        $this->app->make(UsedUpAccountSwitcher::class)->switchWhenUsedUp($agent->id);

        $this->assertSame($own, $agent->refresh()->account_id);

        $this->useUp($own);
        $this->app->make(UsedUpAccountSwitcher::class)->switchWhenUsedUp($agent->id);

        $this->assertSame($spare, $agent->refresh()->account_id);
    }

    public function test_an_agent_leaves_a_refused_account_for_one_that_works_and_stays_there_by_hand(): void
    {
        $this->actor();
        $spare = $this->codexAccount('Spare');
        $own = $this->codexAccount('Own');
        $agent = Agent::query()->findOrFail($this->agentOn($own)->id);
        $chosen = Agent::query()->findOrFail($this->agentOn($own)->id);
        $choice = SwitchAgentAccountData::new('gpt-6-luna', 'low');

        $this->dispatch(new SwitchAgentAccountCommand($chosen->id, $own, $choice));
        $this->dispatch(new RecordRefusedSignInCommand($own));
        $this->app->make(UsedUpAccountSwitcher::class)->switchWhenUsedUp($agent->id);
        $this->app->make(UsedUpAccountSwitcher::class)->switchWhenUsedUp($chosen->id);

        $this->assertSame($spare, $agent->refresh()->account_id);
        $this->assertSame($own, $chosen->refresh()->account_id);
    }

    public function test_without_another_choice_an_agent_stays_on_its_used_up_account(): void
    {
        $this->actor();
        $own = $this->codexAccount('Own');
        $this->heldAccount(new ClaudeAccountProvider(), 'Home');
        $agent = Agent::query()->findOrFail($this->agentOn($own)->id);

        $this->useUp($own);
        $this->app->make(UsedUpAccountSwitcher::class)->switchWhenUsedUp($agent->id);

        $this->assertSame($own, $agent->refresh()->account_id);
    }

    #[WritesRecords('an account that went without an event, as no command does')]
    public function test_an_agent_left_without_an_account_takes_one_of_its_provider_before_its_turn(): void
    {
        $this->actor();
        $own = $this->codexAccount('Own');
        $next = $this->codexAccount('Next');
        $agent = Agent::query()->findOrFail($this->agentOn($own)->id);

        Account::query()->whereKey($own)->delete();
        $this->app->instance(DockerService::class, new SeenDocker());

        $this->app->make(UsedUpAccountSwitcher::class)->switchWhenUsedUp($agent->id);

        $this->assertSame($next, $agent->refresh()->account_id);
    }
}
