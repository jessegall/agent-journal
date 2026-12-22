<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Listeners;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Terminals\Commands\DisconnectChatOfEndedRun\DisconnectChatOfEndedRunCommand;
use Domain\Terminals\Listeners\DisconnectChatOfEndedRun;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(DisconnectChatOfEndedRun::class)]
final class DisconnectChatOfEndedRunTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_chat_goes_offline_when_its_run_ends(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->assertTrue($chat->is_connected);

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertFalse($chat->fresh()->is_connected);
    }

    public function test_the_chat_of_another_run_stays_connected(): void
    {
        $first = $this->startedChat('first-token', 'a1b2c3');
        $second = $this->startedChat('second-token', 'd4e5f6');

        $this->dispatch(new EndDriverRunCommand($first->id));

        $this->assertFalse(TerminalChat::query()->forRun($first->id)->firstOrFail()->is_connected);
        $this->assertTrue(TerminalChat::query()->forRun($second->id)->firstOrFail()->is_connected);
    }

    public function test_a_chat_that_went_on_in_a_new_run_stays_connected_when_the_old_one_ends(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new DisconnectChatOfEndedRunCommand($chat->id, 'an-older-run'));

        $this->assertTrue(TerminalChat::query()->findOrFail($chat->id)->is_connected);
    }
}
