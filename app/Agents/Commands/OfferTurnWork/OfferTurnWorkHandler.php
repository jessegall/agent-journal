<?php

declare(strict_types=1);

namespace App\Agents\Commands\OfferTurnWork;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\TurnOriginReceipt;

final readonly class OfferTurnWorkHandler implements CommandHandler
{
    /**
     * The running turn takes the offered work's origins, so the same work is offered once.
     */
    public function handle(OfferTurnWorkCommand $command): void
    {
        $turn = SessionTurnResolver::ofRequestIn($command->turnId, $command->sessionId)->optional()->resolve()->getOrElse(null);

        if ($turn === null) {
            return;
        }

        foreach ($command->originKeys as $originKey) {
            TurnOriginReceipt::create($turn, $originKey);
        }
    }
}
