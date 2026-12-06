<?php

declare(strict_types=1);

namespace App\Profiles\Queries;

use App\Access\Dtos\StartProfileAuthority;
use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\CommandPermissionQuery as CommandPermissionResolverContract;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Exceptions\ProfileMissing;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\Scopes\LiveSessionScope;
use App\Resolvers\Profiles\PermissionRevocationResolver;
use App\Sessions\Contracts\ProfileRepository;
use App\Sessions\Data\ProcessGrants;
use App\Sessions\Exceptions\ProfileRetired;
use App\Shell\Dtos\ShellPermissions;
use App\Support\Resolver\Attributes\Resolver;

/**
 * What an actor may run, read from the profile its session was started under: the caller's own pinned profile, or a
 * target's live pin, so a caller's rights never widen another agent's ceiling. Revocations limit both. An owner or
 * trusted infrastructure acting without a profile runs under no profile ceiling.
 */
final readonly class CommandPermissionQuery implements CommandPermissionResolverContract
{
    public function __construct(
        private CurrentActor $actors,
        private ProfileRepository $profiles,
        #[Resolver]
        private PermissionRevocationResolver $permissionRevocationResolver,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    public function forCurrentSession(): ShellPermissions
    {
        $authority = $this->actors->authority();

        if (! $authority instanceof StartProfileAuthority) {
            return $this->permissionRevocationResolver->afterRevocations(
                ShellPermissions::granted($authority->description(), ProcessGrants::everything()),
            )->resolve();
        }

        return $this->grantedBy($authority->profile);
    }

    /**
     * @throws ActorNotAllowed
     */
    public function forActor(ActorReference $actor): ShellPermissions
    {
        if ($this->actors->hasActor() && $this->actors->actor()->isSameAs($actor)) {
            return $this->forCurrentSession();
        }

        $withoutSession = ActorNotAllowed::withoutStoredAuthority('actor without a live session');

        $session = $this->agentSessionResolver->withScope(new LiveSessionScope($actor->id))
            ->optional()
            ->resolve()
            ->getOrThrow($withoutSession);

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

        return $this->grantedBy($profile);
    }

    private function grantedBy(ProfileSnapshot $profile): ShellPermissions
    {
        $source = "profile:{$profile->key}@{$profile->revision}";

        $granted = ShellPermissions::granted($source, $profile->processGrants());

        return $this->permissionRevocationResolver->afterRevocations($granted)->resolve();
    }
}
