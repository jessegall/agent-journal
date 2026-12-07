<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopRevokedSessions;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use Domain\Profiles\Models\Profile;
use App\Resolvers\Agents\AgentSessionResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(Profile::class, new PredicateScope('withKey', new Bind('profileKey')))]

#[Scoped(AgentSession::class, new PredicateScope('revocationBatch', new Bind('profileKey'), new Bind('revision')))]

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

    public function handle(StopRevokedSessionsCommand $command): int
    {
        if (! $this->profile->resolve()->isRevisionRetired($command->revision)) {
            return 0;
        }

        $sessions = $this->sessions->resolve();

        foreach ($sessions as $session) {
            $session->requestDeparture(CarbonImmutable::now());
        }

        return $sessions->count();
    }
}
