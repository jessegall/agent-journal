<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Events\TerminalChatDisconnected;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;

#[Tests(DisconnectTerminalChatCommand::class)]
final class DisconnectTerminalChatTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_disconnected_chat_shows_offline_and_names_its_agent(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->ofRun($run->id)->firstOrFail();

        $this->recordEvents();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $this->assertFalse($chat->fresh()->is_connected);
        $this->assertRaised(TerminalChatDisconnected::class, fn (TerminalChatDisconnected $event): bool => $event->agentActorId === $chat->agent_actor_id);
    }
}
