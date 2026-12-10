<?php

declare(strict_types=1);

namespace App\Deprecated\Access;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Access\Dtos\StartProfileAuthority;
use App\Deprecated\Access\Exceptions\ActorNotAllowed;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandPermissionQuery as CommandPermissionResolverContract;
use App\Deprecated\Http\Resolvers\Access\SourceRevocationsResolver;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Sessions\Contracts\AgentProfileReader;
use App\Deprecated\Sessions\Data\ProcessGrant;
use App\Deprecated\Sessions\Data\ProfileSnapshot;
use App\Deprecated\Sessions\Exceptions\ProfileMissing;
use App\Deprecated\Sessions\Exceptions\ProfileRetired;
use App\Deprecated\Shell\Dtos\ShellPermission;
use PhpOption\Option;

/**
 * What an actor may run, read from the profile its session was started under: the caller's own pinned profile, or a
 * target's live pin, so a caller's rights never widen another agent's ceiling. Revocations limit both. An owner or
 * trusted infrastructure acting without a profile runs under no profile ceiling.
 *
 * @deprecated
 */
final readonly class CommandPermissionSource implements CommandPermissionResolverContract
{
    public function __construct(

        private CurrentActor $actors,
        private AgentProfileReader $profiles,

    ) {}

    public function forCurrentSession(): ShellPermission
    {
        $authority = $this->actors->authority();

        if (! $this->isStartProfileAuthority($authority)) {
            $everything = ShellPermission::granted($authority->description(), ProcessGrant::everything());

            return self::afterRevocations($everything);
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

        $agent = AgentResolver::option($actor->id)->resolve();
        $session = $agent->flatMap(self::liveSessionOf(...))->getOrThrow($withoutSession);

        $profile = $this->admittedProfile($session);

        return $this->grantedBy($profile);
    }

    private function admittedProfile(AgentSession $session): ProfileSnapshot|null
    {
        $profileKey = $session->profile_key;
        $revision = $session->profile_revision;

        if ($profileKey === null || $revision === null) {
            return null;
        }

        try {
            return $this->profiles->admittedPin($profileKey, $revision);
        } catch (ProfileRetired|ProfileMissing $cause) {
            throw ActorNotAllowed::withoutStoredAuthority(
                'agent whose profile is no longer admitted',
                previous: $cause,
            );
        }

    }

    private function grantedBy(ProfileSnapshot|null $profile): ShellPermission
    {
        if ($profile === null) {
            $everything = ShellPermission::granted('no profile', ProcessGrant::everything());

            return self::afterRevocations($everything);
        }

        $source = "profile:{$profile->key}@{$profile->revision}";

        $granted = ShellPermission::granted($source, $profile->processGrants());

        return self::afterRevocations($granted);
    }

    /**
     * The permissions narrowed by every revocation of their source, in the order the revocations were made.
     */
    private static function afterRevocations(ShellPermission $permissions): ShellPermission
    {
        $revocations = SourceRevocationsResolver::of($permissions->source)->resolve();
        $narrowed = $permissions;

        foreach ($revocations as $revocation) {
            $narrowed = $revocation->narrowing($narrowed);
        }

        return $narrowed;
    }

    /**
     * The agent's running session, when it has one.
     *
     * @return Option<AgentSession>
     */
    private static function liveSessionOf(Agent $agent): Option
    {
        $live = $agent->loadMissing('liveSession')->liveSession;

        return Option::fromValue($live);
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
