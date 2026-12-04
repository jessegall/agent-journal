<?php

declare(strict_types=1);

namespace App\Problems\Repositories\Support;

use App\Actors\Contracts\CurrentActor;
use App\Agents\AgentInspection;
use App\Agents\Enums\AgentAction;
use App\Agents\Enums\AgentPresence;
use App\Agents\Enums\StatusActionType;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStartChoice;
use App\Drivers\DriverService;
use App\Profiles\Data\ProfileAuthorization;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSnapshot;
use App\Sessions\Contracts\AgentDirectory as AgentDirectoryContract;
use App\Sessions\Contracts\ProfileRepository;
use App\Sessions\Enums\SessionActivityStatus;
use App\States\Exceptions\StackTargetRefused;
use App\Support\AgentStatus;
use App\Support\HomeAgent;
use App\Support\StatusAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Reads the agents the actor may see, each with its live session, in two queries: the agents, and their running
 * sessions.
 */
final readonly class AgentDirectory implements AgentDirectoryContract
{
    /**
     * How many agents Home lists; more agents than this is not a working setup.
     */
    public const int AGENTS_SHOWN = 50;

    public function __construct(
        private CurrentActor $actors,
        private AgentInspection $inspection,
        private DriverService $drivers,
        private ProfileRepository $profiles,
    ) {}

    public function visible(): array
    {
        $agents = $this->visibleQuery()->byCreatedAt()->limit(self::AGENTS_SHOWN)->get();

        return $this->optionsOf($agents);
    }

    public function visibleAmong(array $ids): array
    {
        $positions = array_flip($ids);
        $found = $this->visibleQuery()->whereKey($ids)->limit(count($ids))->get();

        return $this->optionsOf($found->sortBy(fn (Agent $agent) => $positions[$agent->id])->values());
    }

    public function visibleAgent(string $agentId): HomeAgent
    {
        $found = $this->visibleAmong([$agentId]);

        if ($found === []) {
            throw StackTargetRefused::forTarget("agent {$agentId}");
        }

        return $found[0];
    }

    public function visibleQuery(): Builder
    {
        return $this->inspection->agentsSeenBy($this->actors->actor());
    }

    /**
     * @param  EloquentCollection<int, Agent>  $agents
     * @return list<HomeAgent>
     */
    private function optionsOf(EloquentCollection $agents): array
    {
        $sessions = AgentSession::query()->ofAgents($agents->modelKeys())->running()->get()->keyBy('agent_id');
        $nextStarts = $this->nextStartsOf($agents);
        $read = [];
        $options = [];

        foreach ($agents as $agent) {
            $session = $sessions->get($agent->id);
            $profile = $this->profileOf($agent, $session, $read);
            $options[] = $this->optionOf($agent, $session, $nextStarts[$agent->id] ?? null, $profile);
        }

        return $options;
    }

    /**
     * The model and effort each agent's next start runs on: the one the owner chose for it, or else its last
     * session's, which a resume starts like.
     *
     * @param  EloquentCollection<int, Agent>  $agents
     * @return array<string, array{string, string|null}>
     */
    private function nextStartsOf(EloquentCollection $agents): array
    {
        $ids = $agents->modelKeys();
        $latestSessions = AgentSession::findLatestOfAgents($ids);
        $choices = AgentStartChoice::findForAgents($ids);

        $latest = array_map(fn (AgentSession $session) => [
            $session->model,
            $session->effort,
        ], $latestSessions);

        $chosen = array_map(fn (AgentStartChoice $choice) => [
            $choice->model,
            $choice->effort,
        ], $choices);

        return [
            ...$latest,
            ...$chosen,
        ];
    }

    /**
     * @param  array{string, string|null}|null  $nextStart  the model and effort the agent's next start runs on
     */
    private function optionOf(
        Agent $agent,
        AgentSession|null $session,
        array|null $nextStart,
        ProfileAuthorization $profile,
    ): HomeAgent {
        $isLive = $session !== null;
        $presence = AgentPresence::of($agent->isRetired(), $isLive);
        $offered = AgentAction::offeredFor($agent->isRetired(), $isLive);
        $activity = $session?->turn_status->activity() ?? SessionActivityStatus::Stopped;
        $canDispatch = $agent->canDispatch($profile);
        $canDispatchNative = $agent->canDispatchNative($profile);

        $actions = array_map(
            fn (AgentAction $action) => StatusAction::of(StatusActionType::from($action->value)),
            $offered,
        );

        $status = new AgentStatus(
            $activity,
            $session === null ? $presence->label() : $activity->label(),
            $session?->turn_failure,
            null,
            null,
            null,
            null,
            $actions,
        );

        $assignee = $agent->assigneeIdentity();
        $isRetired = $agent->isRetired();
        $sessionId = $session?->id;
        $sessionDriver = $session?->driver_key;
        $sessionDriverLabel = $this->sessionDriverLabel($session);

        return new HomeAgent(
            $agent->id,
            $agent->name,
            $agent->profile_key,
            $assignee,
            $isRetired,
            $presence,
            $sessionId,
            $offered,
            $status,
            sessionDriver: $sessionDriver,
            sessionDriverLabel: $sessionDriverLabel,
            sessionModel: $session->model ?? $nextStart[0] ?? null,
            sessionEffort: $session->effort ?? $nextStart[1] ?? null,
            canDispatch: $canDispatch,
            canDispatchNative: $canDispatchNative,
        );
    }

    /**
     * The profile the agent's rights are weighed against: its live session's pin, or the profile it would start on;
     * each pin is read once for the whole list.
     *
     * @param  array<string, ProfileAuthorization>  $read
     */
    private function profileOf(Agent $agent, AgentSession|null $session, array &$read): ProfileAuthorization
    {
        $key = ProfileKey::fromString($session->profile_key ?? $agent->profile_key);
        $revision = $session?->profile_revision;
        $readKey = "{$key}@{$revision}";

        $read[$readKey] ??= $this->snapshotOf($key, $revision)->authorization;

        return $read[$readKey];
    }

    private function snapshotOf(ProfileKey $key, int|null $revision): ProfileSnapshot
    {
        if ($revision === null) {
            return $this->profiles->snapshotFor($key);
        }

        return $this->profiles->admittedPin($key, $revision);
    }

    private function sessionDriverLabel(AgentSession|null $session): string|null
    {
        if ($session === null) {
            return null;
        }

        return $this->drivers->get($session->driver_key)->label();
    }
}
