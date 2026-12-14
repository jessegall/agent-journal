<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\DisconnectTerminalChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use Domain\Terminals\Models\TerminalChat;
use Generator;

#[Handles(DisconnectTerminalChatCommand::class)]
final readonly class DisconnectTerminalChatHandler extends CommandHandler
{
    /**
     * Marks the chat offline, and its agent with it, so the chat shows Offline at once.
     *
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, MarkActorOfflineCommand, mixed, TerminalChat>
     */
    public function handle(TerminalChat $terminalChat): Generator
    {
        $terminalChat->disconnect();

        yield new MarkActorOfflineCommand($terminalChat->agent_actor_id);

        return $terminalChat;
    }
}
