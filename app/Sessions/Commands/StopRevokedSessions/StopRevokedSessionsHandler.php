<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopRevokedSessions;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Contracts\AgentProfileReader;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(AgentSession::class, new PredicateScope('revocationBatch', new Bind('profileKey'), new Bind('revision')))]

/**
 * Stops a batch of the running sessions started from a retired profile revision.
 */
final readonly class StopRevokedSessionsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private AgentSessionResolver $sessions,

        // ----------[ Dependencies ]----------

        private AgentProfileReader $profiles,

    ) {}

    public function handle(StopRevokedSessionsCommand $command): int
    {
        if (! $this->profiles->isRevisionRetired($command->profileKey, $command->revision)) {
            return 0;
        }

        $sessions = $this->sessions->resolve();

        foreach ($sessions as $session) {
            $session->requestDeparture(CarbonImmutable::now());
        }

        return $sessions->count();
    }
}
