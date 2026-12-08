<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\AuthoritySource;
use App\Access\Dtos\StartProfileAuthority;
use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandPermissionQuery as CommandPermissionResolverContract;
use App\Resolvers\Access\PermissionRevocationResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\Scopes\LiveSessionScope;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Data\ProcessGrant;
use App\Sessions\Data\ProfileSnapshot;
use App\Sessions\Exceptions\ProfileMissing;
use App\Sessions\Exceptions\ProfileRetired;
use App\Shell\Dtos\ShellPermission;
use App\Support\Resolver\Attributes\Resolver;

/**
 * What an actor may run, read from the profile its session was started under: the caller's own pinned profile, or a
 * target's live pin, so a caller's rights never widen another agent's ceiling. Revocations limit both. An owner or
 * trusted infrastructure acting without a profile runs under no profile ceiling.
 */
final readonly class CommandPermissionSource implements CommandPermissionResolverContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private PermissionRevocationResolver $revocation,

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,
        private AgentProfileReader $profiles,

    ) {}

    public function forCurrentSession(): ShellPermission
    {
        $authority = $this->actors->authority();

        if (! $this->isStartProfileAuthority($authority)) {
            return $this->revocation->afterRevocations(
                ShellPermission::granted($authority->description(), ProcessGrant::everything()),
            )->resolve();
        }

        return $this->grantedBy($authority->profile);
    }

    /**
     * @throws ActorNotAllowed
     */
    public function forActor(ActorReference $actor): ShellPermission
    {
        if ($this->isCurrentActor($actor)) {
            return $this->forCurrentSession();
        }

        $withoutSession = ActorNotAllowed::withoutStoredAuthority('actor without a live session');

        $session = $this->session->withScope(new LiveSessionScope($actor->id))
            ->resolveOrThrow($withoutSession);

        $profile = $this->admittedProfile($session);

        return $this->grantedBy($profile);
    }

    private function admittedProfile(AgentSession $session): ProfileSnapshot
    {
        try {
            $profileKey = $session->profile_key;

            return $this->profiles->admittedPin(
                $profileKey,
                $session->profile_revision,
            );
        } catch (ProfileRetired|ProfileMissing $cause) {
            throw ActorNotAllowed::withoutStoredAuthority(
                'agent whose profile is no longer admitted',
                previous: $cause,
            );
        }

    }

    private function grantedBy(ProfileSnapshot $profile): ShellPermission
    {
        $source = "profile:{$profile->key}@{$profile->revision}";

        $granted = ShellPermission::granted($source, $profile->processGrants());

        return $this->revocation->afterRevocations($granted)->resolve();
    }

    /**
     * @phpstan-assert-if-true StartProfileAuthority $authority
     */
    private function isStartProfileAuthority(AuthoritySource $authority): bool
    {
        return $authority instanceof StartProfileAuthority;
    }

    private function isCurrentActor(ActorReference $actor): bool
    {
        return $this->actors->hasActor() && $this->actors->actor()->isSameAs($actor);
    }
}
