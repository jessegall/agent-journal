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
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\DelegatingResolver;
use App\Support\Resolver\Resolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the journal knows about one agent session when it decides which skills the session gets: the agent, the
 * session, the profile revision it was started with and that profile's skill access, and its driver.
 *
 * @extends DelegatingResolver<SkillRecipient>
 */
#[Scoped]
final class SkillRecipientResolver extends DelegatingResolver
{
    private function __construct(private readonly AgentSession $session) {}

    public static function forSession(AgentSession $session): self
    {
        return new self($session);
    }

    protected function delegate(): Resolver
    {
        return new CallbackResolver($this->context(...));
    }

    private function context(ProfileRepository $profiles): SkillRecipient
    {
        $resource = $this->session->asResource();
        $agent = AgentResolver::oneById($resource->agentId)->resolve();
        $actor = ActorReference::ofClass(Agent::class, $agent->id);
        $driver = DriverKey::fromString($resource->driverKey);
        $profile = $this->profile($profiles);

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
    private function profile(ProfileRepository $profiles): StartProfile
    {
        $key = ProfileKey::fromString($this->session->profile_key);
        $snapshot = $profiles->snapshotAt($key, $this->session->profile_revision);
        $availability = ProfileSkillAvailabilityResolver::forProfile($key)->resolve();

        return StartProfile::of($snapshot, $availability);
    }
}
