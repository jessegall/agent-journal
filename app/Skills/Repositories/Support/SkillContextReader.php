<?php

declare(strict_types=1);

namespace App\Skills\Repositories\Support;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Drivers\Data\DriverKey;
use App\Profiles\Data\ProfileKey;
use App\Sessions\Contracts\AgentRepository;
use App\Sessions\Contracts\CurrentSession;
use App\Sessions\Contracts\ProfileRepository;
use App\Skills\Data\SkillContext;
use App\Skills\Data\StartProfile;
use App\Skills\Exceptions\SkillAgentHidden;
use App\Skills\Exceptions\SkillContextUnavailable;
use App\Skills\SkillAvailabilityReader;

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
        private SkillAvailabilityReader $availabilities,
    ) {}

    /**
     * The context of the agent calling in this request.
     *
     * @throws SkillContextUnavailable
     */
    public function current(): SkillContext
    {
        $session = AgentSession::findById($this->session->sessionId());

        $agent = Agent::query()->whereKey($session->agent_id)->firstOrFail();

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
     * @param  list<Agent>  $agents
     * @return list<Agent>
     */
    public function visible(array $agents): array
    {
        $labels = $this->agents->labelsFor(array_map(fn (Agent $agent) => $agent->id, $agents));

        $visible = array_filter($agents, fn (Agent $agent) => isset($labels[$agent->id]));

        return array_values($visible);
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

        $session = AgentSession::findLatestOf($agent->id) ?? throw SkillContextUnavailable::neverStarted($agent->id);

        return $this->contextOf($agent, $session, $this->profileOf($session));
    }

    /**
     * The context of one session, for trusted Core work such as a refresh run by the system actor.
     *
     * @throws SkillContextUnavailable
     */
    public function forSession(AgentSession $session): SkillContext
    {
        $agent = Agent::query()->whereKey($session->agent_id)->firstOrFail();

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
        $availability = $this->availabilities->forProfile($key);

        return StartProfile::of(
            $snapshot,
            $availability,
        );
    }
}
