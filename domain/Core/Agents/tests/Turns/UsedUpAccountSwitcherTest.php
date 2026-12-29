<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Turns;

use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\UsesUpAccounts;
use Domain\Core\Agents\Turns\UsedUpAccountSwitcher;
use Tests\Support\Attributes\TestSubject;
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
}
