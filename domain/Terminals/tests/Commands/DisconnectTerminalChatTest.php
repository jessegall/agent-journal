<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\PresenceReader;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Events\TerminalChatDisconnected;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DisconnectTerminalChatCommand::class)]
final class DisconnectTerminalChatTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_disconnected_chat_shows_offline_and_names_its_agent(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new RecordActorPresenceCommand($chat->agent_actor_id));
        $this->recordEvents();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $this->assertFalse($chat->fresh()->is_connected);
        $this->assertFalse($this->domain(PresenceReader::class)->isOnline($chat->agent_actor_id));

        $this->assertRaised(
            TerminalChatDisconnected::class,
            fn (TerminalChatDisconnected $event): bool => $event->agentActorId === $chat->agent_actor_id,
        );
    }
}
