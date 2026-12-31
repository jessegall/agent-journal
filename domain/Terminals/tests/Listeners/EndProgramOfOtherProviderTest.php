<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Listeners;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\RelayDriver;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Listeners\EndProgramOfOtherProvider;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\WantedStarts;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndProgramOfOtherProvider::class)]
final class EndProgramOfOtherProviderTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use SeedsAccounts;

    public function test_the_program_ends_after_its_turn_once_the_agent_is_on_another_provider(): void
    {
        $chat = $this->childChat();

        $this->switchTo($chat, $this->heldAccount(new ClaudeAccountProvider(), 'Work'), 'haiku');

        $this->assertSame(RelayDriver::class, Agent::query()->findOrFail($this->agentIdOf($chat))->driver);
        $this->assertTrue($this->isAskedToLeave($chat));
    }

    public function test_a_change_within_the_provider_leaves_the_program_open(): void
    {
        $chat = $this->childChat();
        $agent = Agent::query()->findOrFail($this->agentIdOf($chat));

        $this->switchTo($chat, $agent->account_id, 'gpt-6.2-sol');

        $this->assertFalse($this->isAskedToLeave($chat));
    }

    /**
     * The chat of a Codex agent that works without a terminal.
     */
    private function childChat(): TerminalChat
    {
        $child = $this->dispatchedBy($this->startedParent());

        return TerminalChat::query()->inInbox($child->inboxId)->sole();
    }

    private function switchTo(TerminalChat $chat, string $accountId, string $model): void
    {
        $data = SwitchAgentAccountData::new($model, 'low');

        $this->dispatch(new SwitchAgentAccountCommand($this->agentIdOf($chat), $accountId, $data));
    }

    private function isAskedToLeave(TerminalChat $chat): bool
    {
        return $this->app->make(WantedStarts::class)->isAskedToLeave($chat->fresh()->driver_run_id);
    }
}
