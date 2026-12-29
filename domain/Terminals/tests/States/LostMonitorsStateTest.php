<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\States;

use App\Drivers\Claude\HookProtocol;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\States\LostMonitorsState;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LostMonitorsState::class)]
final class LostMonitorsStateTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_first_prompt_after_a_new_start_names_the_monitors_that_ended_once(): void
    {
        $chat = $this->chat();

        $this->stopWith($chat, [
            ['id' => 'm1', 'type' => 'monitor', 'description' => 'The build', 'command' => 'tail -f build.log'],
            ['id' => 's1', 'type' => 'shell', 'description' => 'A download', 'command' => 'curl -O file'],
        ]);
        $this->startTerminalAgain($chat, 'a-second-token');

        $first = $this->prompt($chat)->context->getOrElse('');

        $this->assertStringContainsString('The build: tail -f build.log', $first);
        $this->assertStringNotContainsString('A download', $first);
        $this->assertStringNotContainsString('tail -f build.log', $this->prompt($chat)->context->getOrElse(''));
    }

    public function test_a_monitor_that_ended_before_the_terminal_started_again_is_not_named(): void
    {
        $chat = $this->chat();

        $this->stopWith($chat, [['id' => 'm1', 'type' => 'monitor', 'description' => 'The build']]);
        $this->stopWith($chat, []);
        $this->startTerminalAgain($chat, 'a-second-token');

        $this->assertStringNotContainsString('The build', $this->prompt($chat)->context->getOrElse(''));
    }

    /**
     * The chat of a new terminal whose agent runs Claude.
     */
    private function chat(): TerminalChat
    {
        return TerminalChat::query()->forRun($this->startedClaudeChat()->id)->sole();
    }

    /**
     * Has the agent's turn stop with the tasks still running beside it.
     *
     * @param  TerminalChat  $chat
     * @param  list<array<string, string>>  $tasks
     */
    private function stopWith(TerminalChat $chat, array $tasks): void
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'Stop',
            'session_id' => 'one',
            'background_tasks' => $tasks,
        ]);

        $this->dispatch(new ListenHookCommand($chat->agent_actor_id, $call));
    }

    /**
     * What the agent's next prompt gets back.
     */
    private function prompt(TerminalChat $chat): HookResponse
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'UserPromptSubmit',
            'session_id' => 'one',
            'prompt' => 'Go on.',
        ]);

        return $this->dispatch(new ListenHookCommand($chat->agent_actor_id, $call));
    }
}
