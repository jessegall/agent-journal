<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\ReplaceSessionToken;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Sessions\Commands\ReplaceSessionToken\ReplaceSessionTokenCommand;

/**
 * Issues the session's first token, or puts the new one in place of the last, which stops working at once.
 *
 * @deprecated
 */
final readonly class ReplaceSessionTokenHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentSessionResolver $session,

    ) {}

    public function handle(ReplaceSessionTokenCommand $command): void
    {
        $session = $this->session->byId($command->sessionId)->resolve();

        $credential = $session->sessionToken;

        $digest = $command->digest;

        if ($credential === null) {
            $session->issueSessionToken($digest);

            return;
        }

        $credential->rotateTo($digest);
    }
}
