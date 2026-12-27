<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentStartOptions;
use Domain\Terminals\Commands\StartLocalAgent\StartLocalAgentCommand;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartLocalAgentCommand::class)]
final class StartLocalAgentTest extends EngineTestCase
{
    use DispatchesLocalAgents;

    public function test_the_terminal_of_an_agent_is_asked_to_start_a_writer_in_a_copy_of_its_own(): void
    {
        $parent = $this->startedParent();
        $options = new AgentStartOptions(new CodexAccountProvider(), 'gpt-6-luna', 'low', 'Ada', isWriter: true);

        $started = $this->asActor(
            $parent->agent_actor_id,
            fn (): StartedConversationData => $this->dispatch(
                new StartLocalAgentCommand($parent->agent_actor_id, $options),
            ),
        );

        $chat = TerminalChat::query()->forAgent($started->agentActorId)->sole();

        $this->assertTrue($chat->is_in_copy);
        $this->assertSame($parent->agent_actor_id, $chat->parent_actor_id->get());
        $this->assertSame([$chat->copy_branch->get()], array_column($this->startsOf($parent), 'branch'));
    }

    public function test_an_agent_without_a_connected_terminal_starts_none(): void
    {
        $agent = $this->startedParent();
        $options = new AgentStartOptions(new CodexAccountProvider(), 'gpt-6-luna', 'low', 'Ada', isWriter: false);

        $this->dispatch(new EndDriverRunCommand($agent->driver_run_id));

        $this->assertThrows(
            fn () => $this->dispatch(new StartLocalAgentCommand($agent->agent_actor_id, $options)),
            TerminalChatRefused::class,
        );
    }
}
