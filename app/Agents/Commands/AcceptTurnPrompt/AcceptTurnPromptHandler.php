<?php

declare(strict_types=1);

namespace App\Agents\Commands\AcceptTurnPrompt;

use App\Bus\Contracts\CommandHandler;
use App\Sessions\Models\SessionTurn;

final readonly class AcceptTurnPromptHandler implements CommandHandler
{
    public function handle(AcceptTurnPromptCommand $command): void
    {
        $turn = SessionTurn::findOfRequest($command->turnId);

        if ($turn !== null && $turn->session_id === $command->sessionId) {
            $turn->acceptPrompt($command->prompt);
        }
    }
}
