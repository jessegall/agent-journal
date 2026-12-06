<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use PhpOption\Option;

final readonly class ReadTurnContainerStart
{
    /**
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('selection.turnId')]
        private SessionTurnResolver $turn,

        #[Optional, Bind('selection.sessionId')]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Option<SessionTurn>
     */
    public function turn(): Option
    {
        return $this->turn->resolve();
    }

    /**
     * @return Option<AgentSession>
     */
    public function session(): Option
    {
        return $this->session->resolve();
    }
}
