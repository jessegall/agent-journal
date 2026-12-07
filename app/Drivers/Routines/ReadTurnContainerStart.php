<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use PhpOption\Option;

final readonly class ReadTurnContainerStart
{
    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('selection.sessionId')]
        private AgentSessionResolver $session,

    ) {}

    /**
     * The session's turn of that id, none when the session or its turn is gone.
     *
     * @return Option<SessionTurn>
     */
    public function turnOf(string $turnId): Option
    {
        return $this->session->resolve()->flatMap(static fn (AgentSession $session) => $session->turnOf($turnId));
    }

    /**
     * @return Option<AgentSession>
     */
    public function session(): Option
    {
        return $this->session->resolve();
    }
}
