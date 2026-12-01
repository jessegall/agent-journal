<?php

declare(strict_types=1);

namespace App\Resolvers;

use App\Access\Contracts\CurrentAuthorizer;
use App\Actors\Contracts\CurrentActor;
use App\Agents\AgentInspection;
use App\Agents\AgentProjectAccessRows;
use App\Agents\AgentWorkspaces;
use App\Agents\Data\AgentProjectAccessData;
use App\Agents\Data\AgentWorkspaceData;
use App\Agents\Drivers\Enums\ExecutablePlace;
use App\Agents\Enums\AccessType;
use App\Agents\Enums\AgentAction;
use App\Agents\Enums\AgentPresence;
use App\Agents\ResumableConversation;
use App\Exceptions\StackTargetRefused;
use App\Hosts\Contracts\HostOperatorAccess;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Drivers\DriverConversation;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\DriverSwitch;
use App\Models\Projects\HostDriverImageWait;
use App\Models\Sessions\SessionOutcomeDismissal;
use App\Models\Sessions\SessionProcess;
use App\Models\Sessions\SessionRequest;
use App\Policies\AgentPolicy;
use App\Projects\Contracts\AgentProjects;
use App\Sessions\Contracts\AgentDirectory as AgentDirectoryContract;
use App\Sessions\SessionStartOutcome;
use App\Sessions\StopHolds;
use App\Sessions\Values\WorkspaceIdentity;
use App\Support\AgentFacts;
use App\Support\AgentStatusDecision;
use App\Support\HomeAgent;
use App\Time\Contracts\ServerClock;
use App\Values\ProjectOwner;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Reads the agents for Home in a fixed number of queries: the agents, their running sessions and runtimes, the
 * refusals of their starts, their latest start outcomes the viewer has not dismissed, their latest switches and their
 * latest conversations, each for every shown agent at once.
 */
final readonly class AgentDirectory implements AgentDirectoryContract, AgentProjects
{
    /**
     * How many agents Home lists; more agents than this is not a working setup.
     */
    public const int AGENTS_SHOWN = 50;

    /**
     * How many conversations Home offers to resume per agent.
     */
    public const int CONVERSATIONS_SHOWN = 5;

    public function __construct(
        private CurrentActor $actors,
        private AgentInspection $inspection,
        private HostOperatorAccess $operators,
        private ServerClock $clock,
        private CurrentAuthorizer $authorizer,
        private StopHolds $stopHolds,
    ) {}

    public function visible(): array
    {
        return $this->optionsOf($this->visibleQuery()->byCreatedAt()->limit(self::AGENTS_SHOWN)->get());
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

    /**
     * The agents the actor may see, as a query to order and bound.
     *
     * @return Builder<Agent>
     */
    public function visibleQuery(): Builder
    {
        return $this->inspection->agentsSeenBy($this->actors->actor());
    }

    /**
     * Each agent's option, its facts read for every one of them at once.
     *
     * @param  EloquentCollection<int, Agent>  $agents
     * @return list<HomeAgent>
     */
    private function optionsOf(EloquentCollection $agents): array
    {
        $ids = $agents->modelKeys();
        $agents->loadMissing('latestSession');

        $sessions = AgentSession::query()->ofAgents($ids)->running()
            ->limit(self::AGENTS_SHOWN)->get()->keyBy('agent_id');

        $sessionIds = array_values($sessions->map(fn (AgentSession $session): string => $session->id)->all());

        $runtimes = AgentRuntime::query()->ofSessions($sessionIds)->withHost()
            ->limit(self::AGENTS_SHOWN)->get()->keyBy('agent_session_id');

        $starts = SessionProcess::query()->supervised()->ofSessions($sessionIds)
            ->newestFirst()->limit(self::AGENTS_SHOWN * 2)->get()->unique('session_id')
            ->keyBy('session_id');

        // The starts that wait for their host's driver image, read once for every agent shown.
        $imageWaits = HostDriverImageWait::query()
            ->ofStarts(array_values(array_map(strval(...), $starts->pluck('id')->all())))
            ->pluck('session_process_id')->all();

        $stopped = $this->stopHolds->sessionsHeld($sessionIds);

        $requests = DriverRequest::query()->ofAgentRuntimes($runtimes->pluck('id')->all())
            ->bySequenceDescending()->limit(self::AGENTS_SHOWN * 2)->get()->unique('agent_runtime_id')
            ->keyBy('agent_runtime_id');

        $waitingOnSubagents = AgentRuntime::resolveSessionsWaitingOnSubagents(array_values(array_map(
            strval(...),
            $sessions->pluck('id')->all(),
        )));

        $readiness = SessionRequest::resolveLatestReadinessOf(array_values(array_map(
            strval(...),
            $sessions->pluck('id')->all(),
        )));

        $canStop = $this->authorizer->filterActions(AgentPolicy::class, Agent::class, [AccessType::Edit]) !== [];

        $switches = DriverSwitch::query()->ofAgents($ids)->newestCreatedFirst()
            ->limit(self::AGENTS_SHOWN * 2)->get()->unique('agent_id')->keyBy('agent_id');

        $refusals = SessionProcess::resolveRefusalsOf(array_values(array_map(strval(...), $ids)));

        $startOutcomes = $this->startOutcomesOf(array_values(array_map(strval(...), $ids)));

        $grantWorkspaces = AgentProjectGrant::resolveWorkspacesOf(
            array_values(array_filter($agents->map(fn (Agent $agent) => $agent->current_grant_id)->all())),
        );
        $identities = $agents->mapWithKeys(
            fn (Agent $agent) => [$agent->id => WorkspaceIdentity::ofAgentAmong($agent, $grantWorkspaces)],
        );

        $conversations = DriverConversation::query()->ofAgents($ids)
            ->inWorkspaces(array_values($identities->unique()->all()))
            ->newestCreatedFirst()
            ->limit(self::AGENTS_SHOWN * self::CONVERSATIONS_SHOWN)
            ->get()
            ->filter(fn (DriverConversation $row) => $row->isInWorkspace($identities->get($row->agent_id)))
            ->groupBy('agent_id');

        $workspaces = AgentWorkspaces::summariesOf($agents);

        $projectChanges = AgentProjectChange::findLatestOfAgents(array_values($agents->map(
            fn (Agent $agent) => $agent->id,
        )->all()));

        $projectAccess = AgentProjectAccessRows::of($agents);

        $now = $this->clock->now();

        return array_values($agents->map(function (Agent $agent) use (
            $workspaces,
            $projectChanges,
            $projectAccess,
            $now,
            $sessions,
            $runtimes,
            $starts,
            $requests,
            $switches,
            $conversations,
            $refusals,
            $startOutcomes,
            $waitingOnSubagents,
            $readiness,
            $canStop,
            $imageWaits,
            $stopped,
        ): HomeAgent {
            $session = $sessions->get($agent->id);
            $runtime = $runtimes->get((string) $session?->id);

            return $this->optionOf(
                $agent,
                new AgentFacts(
                    $session,
                    $runtime,
                    $starts->get((string) $session?->id),
                    $requests->get((string) $runtime?->id),
                    $switches->get($agent->id),
                    $startOutcomes[$agent->id] ?? null,
                    in_array($session?->id, $waitingOnSubagents, true),
                    $readiness[(string) $session?->id] ?? null,
                    in_array($starts->get((string) $session?->id)?->id, $imageWaits, true),
                    in_array($session?->id, $stopped, true),
                ),
                $conversations->get($agent->id, new Collection()),
                $refusals[$agent->id] ?? null,
                $canStop,
                $now,
                $workspaces[$agent->id] ?? null,
                $projectChanges[$agent->id] ?? null,
                $projectAccess[$agent->id] ?? [],
            );
        })->all());
    }

    public function projectOf(string $agentId): ProjectOwner
    {
        return Agent::resolveProjectOwnerOf($agentId);
    }

    public function projectsOf(array $ids): array
    {
        return Agent::resolveProjectOwnersOf($ids);
    }

    /**
     * The latest start outcome of each agent, by agent, unless the viewer dismissed that version of it; an older
     * outcome never stands in for a dismissed newer one.
     *
     * @param  list<string>  $ids
     * @return array<string, SessionStartOutcome>
     */
    private function startOutcomesOf(array $ids): array
    {
        $startOutcomes = SessionRequest::findLatestOf($ids)->map(fn (SessionRequest $record) => new SessionStartOutcome(
            $record->agent_id,
            $record->request_id,
            $record->disposition,
            $record->session_id,
            $record->refusal_reason,
        ));

        $dismissed = SessionOutcomeDismissal::resolveDismissedKeysOf(
            $this->actors->actor(),
            array_values($startOutcomes->map(fn (SessionStartOutcome $start) => $start->requestId)->all()),
        );

        return $startOutcomes->reject(
            fn (SessionStartOutcome $start) => in_array($start->key(), $dismissed, true),
        )->all();
    }

    /**
     * @param  Collection<int, DriverConversation>  $conversations
     * @param  list<AgentProjectAccessData>  $projectAccess
     */
    private function optionOf(
        Agent $agent,
        AgentFacts $facts,
        Collection $conversations,
        string|null $startRefusal,
        bool $canStop,
        CarbonImmutable $now,
        AgentWorkspaceData|null $workspace,
        AgentProjectChange|null $projectChange,
        array $projectAccess,
    ): HomeAgent {
        $session = $facts->session;
        $runtime = $facts->runtime;
        $switch = $facts->switch;

        $resumable = array_values($conversations->take(self::CONVERSATIONS_SHOWN)->map(
            fn (DriverConversation $conversation) => new ResumableConversation(
                $conversation->id,
                $conversation->resume_protocol,
                $conversation->created_at->toImmutable(),
            ),
        )->all());

        return new HomeAgent(
            $agent->id,
            $agent->name,
            $agent->profile_key,
            $agent->assigneeIdentity(),
            $agent->isRetired(),
            AgentPresence::of($agent->isRetired(), $session !== null, $switch?->stage, $startRefusal !== null),
            $session?->id,
            $runtime === null ? 0 : $runtime->process_generation,
            $runtime?->hasScreen() === true,
            $switch?->id,
            $switch?->stage,
            AgentAction::offeredFor(
                $agent->isRetired(),
                $session !== null,
                $runtime?->hasScreen() === true,
                $resumable !== [],
                $switch?->stage,
            ),
            $resumable,
            $startRefusal,
            $facts->startOutcome,
            AgentStatusDecision::of(
                $facts->evidence($agent->isRetired(), $canStop, $now),
                $this->operators,
            ),
            $session?->driver_key,
            $session?->driver_label,
            // A change of model or effort holds for the runtime's next turn, so the session shows what it runs at now.
            $runtime?->requested_model ?? $session?->model,
            $facts->hold(),
            sessionEffort: $runtime?->requested_effort ?? $session?->effort,
            workspace: $workspace,
            projectRevision: $agent->project_revision,
            waitingProjectLine: $projectChange?->waitingLine(),
            failedProjectReason: $projectChange?->failure_reason,
            projectAccess: $projectAccess,
            runsInContainer: $runtime?->executablePlace() === ExecutablePlace::Image,
            avatarDriver: $session->driver_key ?? $agent->latestSession?->driver_key,
        );
    }
}
