<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use PhpOption\Option;

final readonly class ReadWorkSession
{
    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL), Bind('selection.sessionId'), Lock]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Option<AgentSession>
     */
    public function read(): Option
    {
        return $this->session->resolve();
    }
}
