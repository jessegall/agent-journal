<?php

declare(strict_types=1);

namespace App\Agents;

use App\Access\Contracts\AuthoritySource;
use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorProvider;
use App\Actors\Exceptions\ActorUnavailable;
use App\Agents\Exceptions\CredentialRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Http\Agents\StartProfileAdmission;
use App\Resolvers\Agents\AgentResolver;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Agents as actors: an agent that exists and is not retired.
 */
final readonly class AgentActorProvider implements ActorProvider
{
    public function __construct(

        // ----------[ Dependencies ]----------

        private StartProfileAdmission $admission,

    ) {}

    public function actor(ActorReference $identity): Actor
    {
        $unavailable = ActorUnavailable::forIdentity($identity);

        $agent = AgentResolver::option($identity->id)->resolve();

        return $agent->filterNot(self::isRetired(...))->getOrThrow($unavailable);
    }

    /**
     * An agent holds the profile its live session was pinned to; an agent without a live session holds none, and
     * one whose pinned profile is no longer admitted is refused.
     */
    public function authority(Actor $actor): Option
    {
        $agent = AgentResolver::option($actor->actorId())->resolve();

        return $agent->flatMap(self::liveSessionOf(...))->flatMap($this->pinnedAuthority(...));
    }

    private static function isRetired(Agent $agent): bool
    {
        return $agent->isRetired();
    }

    /**
     * @return Option<AgentSession>
     */
    private static function liveSessionOf(Agent $agent): Option
    {
        return Option::fromValue($agent->liveSession);
    }

    /**
     * @return Option<AuthoritySource>
     *
     * @throws ActorNotAllowed when the pinned profile is no longer admitted
     */
    private function pinnedAuthority(AgentSession $session): Option
    {
        try {
            return Some::create($this->admission->admit($session->profile_key, $session->profile_revision));
        } catch (CredentialRefused $refusal) {
            throw ActorNotAllowed::withoutStoredAuthority('agent whose profile is no longer admitted', $refusal);
        }
    }
}
