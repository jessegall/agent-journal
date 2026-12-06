<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Drivers\Data\DriverKey;
use App\Profiles\Data\ProfileKey;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Contracts\ProfileRepository;
use App\Skills\Data\SkillRecipient;
use App\Skills\Data\StartProfile;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\RecordResolver;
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
    /**
     * @param  AgentResolver<Agent> & RecordResolver<Agent>  $agent
     */
    private function __construct(
        private readonly AgentSession $session,
        #[Resolver(initializer: self::agentOf(...))]
        private readonly AgentResolver&RecordResolver $agent,
        private readonly ProfileRepository $profiles,
    ) {}

    public static function forSession(AgentSession $session): self
    {
        return self::construct(session: $session);
    }

    protected function resolveValue(): SkillRecipient
    {
        $resource = $this->session->asResource();
        $actor = ActorReference::ofClass(Agent::class, $this->agent->resolve()->id);
        $driver = DriverKey::fromString($resource->driverKey);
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
     * @return AgentResolver<Agent> & RecordResolver<Agent>
     */
    // @phpstan-ignore method.unused (the #[Resolver] initializer of the constructor calls it)
    private static function agentOf(AgentSession $session): AgentResolver&RecordResolver
    {
        return AgentResolver::oneById($session->agent_id);
    }

    /**
     * The profile revision the session was started with, and that profile's skill access.
     */
    private function profile(): StartProfile
    {
        $key = ProfileKey::fromString($this->session->profile_key);
        $snapshot = $this->profiles->snapshotAt($key, $this->session->profile_revision);
        $availability = ProfileSkillAvailabilityResolver::forProfile($key)->resolve();

        return StartProfile::of($snapshot, $availability);
    }
}
