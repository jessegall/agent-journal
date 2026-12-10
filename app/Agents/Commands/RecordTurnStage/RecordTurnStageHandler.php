<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordTurnStage;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Keeps the moment of a stage on the session's turn, the first time the turn reaches it.
 */
final readonly class RecordTurnStageHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

    ) {}

    public function handle(RecordTurnStageCommand $command): void
    {
        $session = $this->session->resolve();

        $turn = $session->turnOf($command->turnId);

        if ($turn->isEmpty()) {
            return;
        }

        $turn->get()->recordStage($command->stage);
    }
}
