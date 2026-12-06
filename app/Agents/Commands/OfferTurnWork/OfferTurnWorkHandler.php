<?php

declare(strict_types=1);

namespace App\Agents\Commands\OfferTurnWork;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\TurnOriginReceipt;
use App\Support\Resolver\Attributes\Resolver;

final readonly class OfferTurnWorkHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SessionTurnResolver $turn,

    ) {}

    /**
     * The running turn takes the offered work's origins, so the same work is offered once.
     */
    public function handle(OfferTurnWorkCommand $command): void
    {
        $found = $this->turn->withIdInSession($command->turnId, $command->sessionId)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $turn = $found->get();

        foreach ($command->originKeys as $originKey) {
            TurnOriginReceipt::create($turn, $originKey);
        }
    }
}
