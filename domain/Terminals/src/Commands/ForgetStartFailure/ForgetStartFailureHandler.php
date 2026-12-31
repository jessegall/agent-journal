<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ForgetStartFailure;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

#[Handles(ForgetStartFailureCommand::class)]
final readonly class ForgetStartFailureHandler extends CommandHandler
{
    /**
     * Takes away the failure of the last start.
     */
    public function handle(ForgetStartFailureCommand $command, TerminalChat $terminalChat): TerminalChatResource
    {
        $terminalChat->forgetStartFailure();

        return $terminalChat->asResource();
    }
}
