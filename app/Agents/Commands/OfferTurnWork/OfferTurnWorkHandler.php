<?php

declare(strict_types=1);

namespace App\Agents\Commands\OfferTurnWork;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Lock;

/**
 * @deprecated
 */
final readonly class OfferTurnWorkHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentSessionResolver $session,

    ) {}

    /**
     * The running turn takes the offered work's origins, so the same work is offered once.
     */
    public function handle(OfferTurnWorkCommand $command): void
    {
        $found = $this->session->byId($command->sessionId)->resolve()->turnOf($command->turnId);

        if ($found->isEmpty()) {
            return;
        }

        $turn = $found->get();

        foreach (array_unique($command->originKeys) as $originKey) {
            if (! $turn->hasOriginReceiptFor($originKey)) {
                $turn->createTurnOriginReceipt($originKey);
            }
        }
    }
}
