<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndQuietTerminalRunCommand::class)]
final class EndQuietTerminalRunTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_chat_that_signed_after_it_was_picked_goes_on(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new EndQuietTerminalRunCommand($chat->id));

        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);
    }

    public function test_a_terminal_that_is_gone_during_a_turn_has_its_agent_go_on_by_itself(): void
    {
        $chat = $this->goneChatAfter(['UserPromptSubmit']);

        $this->assertTrue($chat->start_wanted_since->isDefined());
    }

    public function test_a_terminal_that_is_gone_between_two_turns_leaves_its_agent_at_rest(): void
    {
        $chat = $this->goneChatAfter(['UserPromptSubmit', 'Stop']);

        $this->assertTrue($chat->start_wanted_since->isEmpty());
    }

    /**
     * The chat of a terminal that went quiet for good after its driver reported the events.
     *
     * @param  list<string>  $events
     */
    private function goneChatAfter(array $events): TerminalChat
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, '0123456789abcdef0123456789abcdef'));

        foreach ($events as $event) {
            $this->dispatch(new ReceiveHookCallCommand($run->id, new HookCall($event, [], ToolType::Other)));
        }

        $this->travel(TerminalChat::RETURN_MINUTES + 10)->minutes();
        $this->dispatch(new EndQuietTerminalRunCommand($chat->id));

        return $chat->refresh();
    }
}
