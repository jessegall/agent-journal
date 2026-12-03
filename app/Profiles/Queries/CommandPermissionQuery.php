<?php

declare(strict_types=1);

namespace App\Profiles\Queries;

use App\Access\Data\StartProfileAuthority;
use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandPermissionQuery as CommandPermissionResolverContract;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Exceptions\ProfileMissing;
use App\Profiles\Models\PermissionRevocation;
use App\Sessions\Contracts\ProfileRepository;
use App\Sessions\Data\ProcessGrants;
use App\Sessions\Exceptions\ProfileRetired;
use App\Shell\Data\CommandPermissions;
use App\Support\ActorReference;

/**
 * What an actor may run, read from the profile its session was started under: the caller's own pinned profile, or a
 * target's live pin, so a caller's rights never widen another agent's ceiling. Revocations narrow both. An owner or
 * trusted infrastructure acting without a profile runs under no profile ceiling.
 */
final readonly class CommandPermissionQuery implements CommandPermissionResolverContract
{
    public function __construct(
        private CurrentActor $actors,
        private ProfileRepository $profiles,
    ) {}

    public function forCurrentSession(): CommandPermissions
    {
        $authority = $this->actors->authority();

        if (! $authority instanceof StartProfileAuthority) {
            return PermissionRevocation::resolveNarrow(
                CommandPermissions::granted($authority->description(), ProcessGrants::everything()),
            );
        }

        return $this->grantedBy($authority->profile);
    }

    /**
     * @throws ActorNotAllowed
     */
    public function forActor(ActorReference $actor): CommandPermissions
    {
        if ($this->actors->hasActor() && $this->actors->actor()->isSameAs($actor)) {
            return $this->forCurrentSession();
        }

        $session = AgentSession::findLiveOf($actor->id)
            ?? throw ActorNotAllowed::withoutStoredAuthority('actor without a live session');

        try {
            $profileKey = ProfileKey::fromString($session->profile_key);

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

    private function grantedBy(ProfileSnapshot $profile): CommandPermissions
    {
        $source = "profile:{$profile->key}@{$profile->revision}";

        return PermissionRevocation::resolveNarrow(CommandPermissions::granted($source, $profile->processGrants()));
    }
}
