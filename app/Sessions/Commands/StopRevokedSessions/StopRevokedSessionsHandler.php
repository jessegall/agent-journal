<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopRevokedSessions;

use App\Agents\Commands\RequestAgentSessionDeparture\RequestAgentSessionDepartureCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\Profile;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(Profile::class, new PredicateScope('withKey', new Bind('profileKey')))]

#[Scoped(AgentSession::class, new PredicateScope('revocationBatch', new Bind('profileKey'), new Bind('revision')))]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Stops a batch of the running sessions started from a retired profile revision.
 */
final readonly class StopRevokedSessionsHandler implements CommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ProfileResolver $profile,

        #[Resolve(Resolve::COLLECTION)]
        private AgentSessionResolver $sessions,

    ) {}

    /**
     * @return Generator<int, RequestAgentSessionDepartureCommand, mixed, int>
     */
    public function handle(StopRevokedSessionsCommand $command): Generator
    {
        if (! $this->profile->resolve()->isRevisionRetired($command->revision)) {
            return 0;
        }

        $sessions = $this->sessions->resolve();

        foreach ($sessions as $session) {
            yield new RequestAgentSessionDepartureCommand($session->id);
        }

        return $sessions->count();
    }
}
