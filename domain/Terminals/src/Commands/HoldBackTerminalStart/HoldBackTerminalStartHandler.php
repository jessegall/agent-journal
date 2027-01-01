<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\HoldBackTerminalStart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

#[Handles(HoldBackTerminalStartCommand::class)]
final readonly class HoldBackTerminalStartHandler extends CommandHandler
{
    /**
     * Has the chat raise that its start is held back.
     *
     * @param  HoldBackTerminalStartCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return TerminalChatResource
     */
    public function handle(HoldBackTerminalStartCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        $terminalChat->holdBackStart();

        return $terminalChat->asResource();
    }
}
