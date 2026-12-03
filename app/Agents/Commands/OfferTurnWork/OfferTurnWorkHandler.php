<?php

declare(strict_types=1);

namespace App\Agents\Commands\OfferTurnWork;

use App\Bus\Contracts\CommandHandler;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnOriginReceipt;

final readonly class OfferTurnWorkHandler implements CommandHandler
{
    /**
     * The running turn takes the offered work's origins, so the same work is offered once.
     */
    public function handle(OfferTurnWorkCommand $command): void
    {
        $turn = SessionTurn::findOfRequest($command->turnId);

        if ($turn === null || $turn->session_id !== $command->sessionId) {
            return;
        }

        foreach ($command->originKeys as $originKey) {
            TurnOriginReceipt::create($turn, $originKey);
        }
    }
}
