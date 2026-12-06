<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Access\Contracts\Authorizer;
use App\Access\Contracts\AuthorizerProvider;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\StartProfileAuthority;
use App\Access\Exceptions\ActorNotAllowed;
use App\Access\PolicyAuthorizer;
use App\Access\UnrestrictedAuthorizer;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\CurrentActor;
use App\Profiles\Data\ProfileAuthorization;
use App\Profiles\Enums\AuthorizationType;
use App\Profiles\Exceptions\AgentProfileMissing;
use App\Profiles\Exceptions\ProfileMissing;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\Scopes\LiveSessionScope;
use App\Sessions\Contracts\ProfileRepository;
use App\Sessions\Exceptions\ProfileRetired;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * An agent's authorizer comes from the exact profile revision its start was pinned to, loaded once when the request
 * was admitted; no class or profile name the agent sends is read.
 */
final readonly class ProfileAuthorizerProvider implements AuthorizerProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,
        private ProfileRepository $profiles,
        private PolicyCatalogue $catalogue,
        private Gate $gate,
        private ReflectorFactory $reflectors,

    ) {}

    /**
     * @throws AgentProfileMissing
     */
    public function forActor(Actor $actor): Authorizer
    {
        $authority = $this->actors->authority();

        if (! $authority instanceof StartProfileAuthority) {
            throw AgentProfileMissing::forAuthority($authority->description());
        }

        return $this->authorizerOf($authority->profile->authorization);
    }

    /**
     * Another agent's authorizer comes from the profile its live session was pinned to; an agent without a live
     * session, or whose pinned profile is no longer admitted, has none to evaluate.
     *
     * @throws ActorNotAllowed
     */
    public function forTarget(Actor $target): Authorizer
    {
        $withoutSession = ActorNotAllowed::withoutStoredAuthority('agent without a live session');

        $session = $this->session->withScope(new LiveSessionScope($target->actorId()))
            ->resolveOrThrow($withoutSession);

        try {
            $profileKey = $session->profile_key;

            $profile = $this->profiles->admittedPin(
                $profileKey,
                $session->profile_revision,
            );
        } catch (ProfileRetired|ProfileMissing $cause) {
            throw ActorNotAllowed::withoutStoredAuthority(
                'agent whose profile is no longer admitted',
                previous: $cause,
            );
        }

        return $this->authorizerOf($profile->authorization);
    }

    /**
     * The strategy a frozen profile's authorization asks for: everything, or its pairs through the policies.
     */
    private function authorizerOf(ProfileAuthorization $authorization): Authorizer
    {
        return match ($authorization->type) {
            AuthorizationType::AllowsEverything => new UnrestrictedAuthorizer(),
            AuthorizationType::Policies => new PolicyAuthorizer(
                $authorization,
                $this->catalogue,
                $this->gate,
                $this->reflectors,
            ),
        };
    }
}
