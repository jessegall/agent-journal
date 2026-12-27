<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Codex\RelayDriver;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\StartLocalAgentAgain\StartLocalAgentAgainCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartLocalAgentAgainCommand::class)]
final class StartLocalAgentAgainTest extends EngineTestCase
{
    use DispatchesLocalAgents;

    public function test_a_child_started_again_stays_on_its_headless_driver(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent);
        $chat = TerminalChat::query()->forAgent(Agent::query()->findOrFail($receipt->agentId)->actor_id)->sole();

        $this->startsOf($parent);

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new StartLocalAgentAgainCommand($chat->id));

        $run = DriverRun::query()->withToken($this->startsOf($parent)[0]->token)->sole();

        $this->assertSame([RelayDriver::class, DriverRunType::Terminal], [$run->driver, $run->type]);
    }

    public function test_a_child_that_may_change_files_gets_a_branch_of_its_own_and_keeps_it(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent, ['write']);
        $chat = TerminalChat::query()->forAgent(Agent::query()->findOrFail($receipt->agentId)->actor_id)->sole();
        $first = $this->startsOf($parent)[0]->branch->get();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new StartLocalAgentAgainCommand($chat->id));

        $this->assertTrue($chat->is_in_copy);
        $this->assertStringStartsWith('journal/ada-', $first);
        $this->assertSame($first, $this->startsOf($parent)[0]->branch->get());
    }
}
