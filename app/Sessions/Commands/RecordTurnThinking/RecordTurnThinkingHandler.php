<?php

declare(strict_types=1);

namespace App\Sessions\Commands\RecordTurnThinking;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Adds a batch to the thinking of the turn the generation runs; a batch the turn already holds, or one for a turn the
 * generation does not run, changes nothing.
 */
final readonly class RecordTurnThinkingHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('driver')]
        private AgentSessionResolver $session,

    ) {}

    public function handle(RecordTurnThinkingCommand $command): void
    {
        $session = $this->session->resolve();

        $runsTheTurn = $session->driverRunning($command->generation, $command->turnId)->isDefined();
        $turn = $session->turnOf($command->turnId);

        $hasNoTurnToChange = ! $runsTheTurn || $turn->isEmpty();

        if ($hasNoTurnToChange) {
            return;
        }

        $turn->get()->recordThinking($command->sequence, $command->text);
    }
}
