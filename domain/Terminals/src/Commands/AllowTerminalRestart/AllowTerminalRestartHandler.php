<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\AllowTerminalRestart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Data\AllowTerminalRestartData;
use Domain\Terminals\Models\TerminalChat;

#[Handles(AllowTerminalRestartCommand::class)]
final readonly class AllowTerminalRestartHandler extends CommandHandler
{
    /**
     * Keeps the digest of the code, in the place of an earlier one.
     */
    public function handle(
        AllowTerminalRestartCommand $command,
        TerminalChat $terminalChat,
        AllowTerminalRestartData $data,
    ): TerminalChat
    {
        $terminalChat->allowRestart($data);

        return $terminalChat;
    }
}
