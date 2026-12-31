<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ForgetTerminalStart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

#[Handles(ForgetTerminalStartCommand::class)]
final readonly class ForgetTerminalStartHandler extends CommandHandler
{
    /**
     * Forgets that work waits for the chat of a closed terminal to start.
     *
     * @param  ForgetTerminalStartCommand  $command
     * @param  TerminalChat  $terminalChat
     * @return TerminalChatResource
     */
    public function handle(ForgetTerminalStartCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        $terminalChat->forgetWantedStart();

        return $terminalChat->asResource();
    }
}
