<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReplaceSessionToken;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionToken;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Issues the session's first token, or puts the new one in place of the last, which stops working at once.
 */
final readonly class ReplaceSessionTokenHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

    ) {}

    public function handle(ReplaceSessionTokenCommand $command): void
    {
        $session = $this->session->resolve();
        $credential = $session->sessionToken;

        if ($credential === null) {
            SessionToken::issue($session, $command->digest);

            return;
        }

        $credential->rotateTo($command->digest);
    }
}
