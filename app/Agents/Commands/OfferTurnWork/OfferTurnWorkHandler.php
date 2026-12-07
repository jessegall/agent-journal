<?php

declare(strict_types=1);

namespace App\Agents\Commands\OfferTurnWork;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;

final readonly class OfferTurnWorkHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private AgentSessionResolver $session,

    ) {}

    /**
     * The running turn takes the offered work's origins, so the same work is offered once.
     */
    public function handle(OfferTurnWorkCommand $command): void
    {
        $found = $this->session->resolve()->turnOf($command->turnId);

        if ($found->isEmpty()) {
            return;
        }

        $turn = $found->get();

        foreach ($command->originKeys as $originKey) {
            $turn->createTurnOriginReceipt($originKey);
        }
    }
}
