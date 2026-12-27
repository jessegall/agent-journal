<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\DisconnectChatOfEndedRun\DisconnectChatOfEndedRunCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DisconnectChatOfEndedRunCommand::class)]
final class DisconnectChatOfEndedRunTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_chat_that_went_on_in_a_new_run_stays_connected_when_the_old_one_ends(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new DisconnectChatOfEndedRunCommand($chat->id, 'an-older-run'));

        $this->assertTrue(TerminalChat::query()->findOrFail($chat->id)->is_connected);
    }
}
