<?php

declare(strict_types=1);

namespace App\Skills\Repositories\Support;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Drivers\Data\DriverKey;
use App\Profiles\Data\ProfileKey;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Skills\ProfileSkillAvailabilityResolver;
use App\Sessions\Contracts\AgentRepository;
use App\Sessions\Contracts\CurrentSession;
use App\Sessions\Contracts\ProfileRepository;
use App\Skills\Data\SkillContext;
use App\Skills\Data\StartProfile;
use App\Skills\Exceptions\SkillAgentHidden;
use App\Skills\Exceptions\SkillContextUnavailable;
use App\Support\Eloquent\JournalBuilder;
use Illuminate\Support\Collection;

/**
 * Reads the facts skill conditions decide on for one agent's session: the profile revision it was started with,
 * its driver and provider. It reads no token or secret.
 */
final readonly class SkillContextReader
{
    /**
     * Version 6 runs one environment per installation.
     */
    public const string ENVIRONMENT = 'main';

    public function __construct(
        private CurrentSession $session,
        private AgentRepository $agents,
        private ProfileRepository $profiles,
    ) {}

    /**
     * The context of the agent calling in this request.
     *
     * @throws SkillContextUnavailable
     */
    public function current(): SkillContext
    {
        $session = AgentSessionResolver::oneById($this->session->sessionId())->resolve();

        $agent = AgentResolver::oneById($session->agent_id)->resolve();

        $profile = $this->profileOf($session);

        return $this->contextOf(
            $agent,
            $session,
            $profile,
        );
    }

    /**
     * The agents of the list that the actor of this request may see, in the list's order.
     *
     * @param  Collection<int, Agent>  $agents
     * @return Collection<int, Agent>
     */
    public function visible(Collection $agents): Collection
    {
        $labels = $this->agents->labelsFor($agents->pluck('id')->all());

        return $agents->filter(fn (Agent $agent) => isset($labels[$agent->id]))->values();
    }

    /**
     * The context of an agent's latest session, for a preview by an actor who may see that agent.
     *
     * @throws SkillAgentHidden
     * @throws SkillContextUnavailable
     */
    public function forAgent(Agent $agent): SkillContext
    {
        if ($this->agents->labelsFor([$agent->id]) === []) {
            throw SkillAgentHidden::for();
        }

        $agentId = $agent->id;
        $session = AgentSessionResolver::withScope(fn (JournalBuilder $query) => $this->latestOf($query, $agentId))
            ->optional()
            ->resolve()
            ->getOrThrow(SkillContextUnavailable::neverStarted($agentId));

        return $this->contextOf($agent, $session, $this->profileOf($session));
    }

    /**
     * The context of one session, for trusted Core work such as a refresh run by the system actor.
     *
     * @throws SkillContextUnavailable
     */
    public function forSession(AgentSession $session): SkillContext
    {
        $agent = AgentResolver::oneById($session->agent_id)->resolve();

        $profile = $this->profileOf($session);

        return $this->contextOf(
            $agent,
            $session,
            $profile,
        );
    }

    private function contextOf(Agent $agent, AgentSession $session, StartProfile $profile): SkillContext
    {
        $sessionResource = $session->asResource();
        $actor = ActorReference::ofClass(Agent::class, $sessionResource->agentId);
        $driver = DriverKey::fromString($sessionResource->driverKey);

        return new SkillContext(
            actor: $actor,
            sessionId: $sessionResource->id,
            environment: self::ENVIRONMENT,
            profile: $profile,
            driver: $driver,
            provider: null,
        );
    }

    /**
     * The profile revision the session was pinned to; sessions pinned alike share one read.
     */
    private function profileOf(AgentSession $session): StartProfile
    {
        $key = ProfileKey::fromString($session->profile_key);

        $snapshot = $this->profiles->snapshotAt($key, $session->profile_revision);
        $availability = ProfileSkillAvailabilityResolver::forProfile($key)->resolve();

        return StartProfile::of(
            $snapshot,
            $availability,
        );
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    private function latestOf(JournalBuilder $query, string $agentId): void
    {
        $query->ofAgents([$agentId])->newestFirst();
    }
}
