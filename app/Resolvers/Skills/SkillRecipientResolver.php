<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Contracts\AgentProfileReader;
use App\Skills\Data\SkillRecipient;
use App\Skills\Data\StartProfile;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the journal knows about one agent session when it decides which skills the session gets: the agent, the
 * session, the profile revision it was started with and that profile's skill access, and its driver.
 *
 * @extends AbstractResolver<SkillRecipient>
 *
 * @deprecated
 */
#[Scoped]
final class SkillRecipientResolver extends AbstractResolver
{
    private function __construct(
        private readonly AgentSession $session,
        private readonly AgentProfileReader $profiles,
    ) {}

    public static function forSession(AgentSession $session): self
    {
        return self::construct(session: $session);
    }

    protected function resolveValue(): SkillRecipient
    {
        $resource = $this->session->asResource();
        $agent = AgentResolver::one($this->session->agent_id)->resolve();
        $actor = ActorReference::of($agent);
        $driver = $resource->driverKey;
        $profile = $this->profile();

        return new SkillRecipient(
            actor: $actor,
            sessionId: $resource->id,
            environment: SkillRecipient::ENVIRONMENT,
            profile: $profile,
            driver: $driver,
        );
    }

    /**
     * The profile revision the session was started with, and that profile's skill access; none for a session started
     * without a profile.
     */
    private function profile(): StartProfile
    {
        $key = $this->session->profile_key;
        $revision = $this->session->profile_revision;
        $availability = SkillAvailabilityResolver::forProfile($key)->resolve();

        if ($key === null || $revision === null) {
            return new StartProfile(null, $availability);
        }

        $snapshot = $this->profiles->snapshotAt($key, $revision);

        return StartProfile::of($snapshot, $availability);
    }
}
