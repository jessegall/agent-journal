<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\RecordTurnThinking;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Sessions\Commands\RecordTurnThinking\RecordTurnThinkingCommand;

/**
 * Adds a batch to the thinking of the turn the generation runs; a batch the turn already holds, or one for a turn the
 * generation does not run, changes nothing.
 *
 * @deprecated
 */
final readonly class RecordTurnThinkingHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('driver')]
        private AgentSessionResolver $session,

    ) {}

    public function handle(RecordTurnThinkingCommand $command): void
    {
        $session = $this->session->byId($command->sessionId)->resolve();

        $runsTheTurn = $session->driverRunning($command->generation, $command->turnId)->isDefined();
        $turn = $session->turnOf($command->turnId);
        $hasNoTurnToChange = ! $runsTheTurn || $turn->isEmpty();

        if ($hasNoTurnToChange) {
            return;
        }

        $turn->get()->recordThinking($command->sequence, $command->text);
    }
}
