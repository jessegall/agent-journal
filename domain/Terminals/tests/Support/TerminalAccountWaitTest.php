<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Enums\AccountChangeWait;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalAccountWait;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalAccountWait::class)]
final class TerminalAccountWaitTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsTerminalChats;

    public function test_the_menu_of_an_open_terminal_says_what_the_change_waits_for(): void
    {
        $this->startedClaudeChat();

        $chat = TerminalChat::query()->sole();
        $agent = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $wait = $this->app->make(TerminalAccountWait::class);

        $this->assertTrue($wait->waitOf($agent)->isEmpty());

        $accountId = $this->heldAccount(new ClaudeAccountProvider(), 'Work');
        $data = SwitchAgentAccountData::new('sonnet', 'high');

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $accountId, $data));

        $this->assertSame(AccountChangeWait::Turn->label(), $wait->waitOf($agent)->get());
    }
}
