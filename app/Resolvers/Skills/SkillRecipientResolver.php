<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Contracts\ProfileRepository;
use App\Skills\Data\SkillRecipient;
use App\Skills\Data\StartProfile;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the journal knows about one agent session when it decides which skills the session gets: the agent, the
 * session, the profile revision it was started with and that profile's skill access, and its driver.
 *
 * @extends AbstractResolver<SkillRecipient>
 */
#[Scoped]
final class SkillRecipientResolver extends AbstractResolver
{
    private function __construct(
        private readonly AgentSession $session,
        private readonly ProfileRepository $profiles,
    ) {}

    public static function forSession(AgentSession $session): self
    {
        return self::construct(session: $session);
    }

    protected function resolveValue(): SkillRecipient
    {
        $resource = $this->session->asResource();
        $agent = AgentResolver::oneById($this->session->agent_id)->resolve();
        $actor = ActorReference::of($agent);
        $driver = $resource->driverKey;
        $profile = $this->profile();

        return new SkillRecipient(
            actor: $actor,
            sessionId: $resource->id,
            environment: SkillRecipient::ENVIRONMENT,
            profile: $profile,
            driver: $driver,
            provider: null,
        );
    }

    /**
     * The profile revision the session was started with, and that profile's skill access.
     */
    private function profile(): StartProfile
    {
        $key = $this->session->profile_key;
        $snapshot = $this->profiles->snapshotAt($key, $this->session->profile_revision);
        $availability = ProfileSkillAvailabilityResolver::forProfile($key)->resolve();

        return StartProfile::of($snapshot, $availability);
    }
}
