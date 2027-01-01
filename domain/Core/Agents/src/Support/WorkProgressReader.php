<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\PageMemory;
use App\Engine\Domains\QueryLimit;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Enums\StoppedWork;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Engine\Sessions\Subagents\Contracts\NativeSubagentReader;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Contracts\WorkWaitSource;
use Domain\Core\Agents\Dto\AssignmentWaits;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Dto\WorkWait;
use Domain\Core\Agents\Enums\StoppedBecause;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Messages\AssignmentReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\WaitingState;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query;
use Illuminate\Support\Arr;

/**
 * Reads how far child agents are and what they did: a native child from the runs of its host, a journal child agent
 * from the inbox of its assignment and its own runs there.
 */
#[Scoped]
final readonly class WorkProgressReader
{
    public function __construct(
        private NativeSubagentReader $nativeAgents,
        private DriverRunStore $runs,
        private KnownFrameReader $frames,
        private AssignmentReader $assignments,
        private AgentStartsReader $starts,
        private Journal $journal,
        private OwnerInboxReader $ownerInboxes,
        private PageMemory $page,
    ) {}

    /**
     * How far each of the child agents is, by its id; an agent that is no child agent is left out.
     *
     * @param  Collection<int, Agent>  $agents
     * @param  Option<list<string>>  $waiting  actors already found to be waiting
     * @return array<string, WorkProgress>
     */
    public function progressOf(Collection $agents, Option $waiting = new None()): array
    {
        $agentIds = $agents->pluck('id')->values()->all();

        return $this->page->rememberEach(self::class, $agentIds, function (
            array $unreadIds,
        ) use ($agents, $waiting): array {
            $unread = $agents->whereIn('id', $unreadIds)->values();

            return [...$this->nativeProgressOf($unread), ...$this->journalProgressOf($unread, $waiting)];
        });
    }

    /**
     * How far each child agent is that starts, works or waits among those the query keeps, by its id.
     *
     * @param  ModelQuery<Agent>  $agents
     * @param  Option<list<string>>  $actorIds  the actors already selected by the query
     * @return array<string, WorkProgress>
     */
    public function atWorkAmong(ModelQuery $agents, Option $actorIds = new None()): array
    {
        return self::withoutOver($this->possiblyAtWorkAmong($agents, $actorIds));
    }

    /**
     * How far each child agent is that is not over for sure among those the query keeps, by its id. The others are left
     * out first, as reading how far one is takes a few queries.
     *
     * @param  ModelQuery<Agent>  $agents
     * @param  Option<list<string>>  $actorIds  the actors already selected by the query
     * @return array<string, WorkProgress>
     */
    public function possiblyAtWorkAmong(ModelQuery $agents, Option $actorIds = new None()): array
    {
        $selected = $actorIds->getOrCall(static fn (): array => $agents->clone()->textsOf('actor_id'));

        if ($selected === []) {
            return [];
        }

        $waiting = $this->waitingActorIds($selected);
        $candidates = $agents->clone()->possiblyAtWork($waiting)->inPartsById();
        $progress = [];

        foreach ($candidates->chunk(QueryLimit::RECORD_LIMIT) as $part) {
            $batch = new Collection($part->all());
            $progress += $this->progressOf($batch, new Some($waiting));
        }

        return $progress;
    }

    /**
     * The progress of those whose work is not over.
     *
     * @param  array<string, WorkProgress>  $progress
     * @return array<string, WorkProgress>
     */
    private static function withoutOver(array $progress): array
    {
        return Arr::reject($progress, static fn (WorkProgress $found): bool => $found->status->isOver());
    }

    /**
     * Which of the actors wait for a process or for a user, by their ids.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function waitingActorIds(array $actorIds): array
    {
        $waiting = $this->page->rememberEach('waiting-actors', $actorIds, $this->readWaiting(...));

        return array_keys($waiting);
    }

    /**
     * Which of the actors wait as is stored now, each by its id.
     *
     * @param  list<string>  $actorIds
     * @return array<string, true>
     */
    private function readWaiting(array $actorIds): array
    {
        $waiting = $this->frames->holdersOf(WaitingState::class, $actorIds);

        foreach ($this->waitSources() as $source) {
            array_push($waiting, ...$source->waitingActorIds($actorIds));
        }

        return array_fill_keys($waiting, true);
    }

    /**
     * The tools the child agent itself used for its work, without those of the agent that started it and those of other
     * work it did.
     *
     * @param  AgentResource  $agent
     * @param  int  $limit  the most tools it gives
     * @return list<DriverRunToolCall>
     */
    public function toolCallsOf(AgentResource $agent, int $limit = DriverRunStore::TOOL_CALLS_LIMIT): array
    {
        foreach ($agent->nativeKey as $key) {
            return $this->nativeAgents->toolCallsOf($key, $limit);
        }

        return self::workRunsOf($agent)
            ->map($this->runs->toolCallsOf(?, ToolType::cases(), $limit))
            ->getOrElse([]);
    }

    /**
     * The files the child agent changed for its work, without reading the tools it used.
     *
     * @param  AgentResource  $agent
     * @return list<DriverRunFileChangeResource>
     */
    public function fileChangesOf(AgentResource $agent): array
    {
        foreach ($agent->nativeKey as $key) {
            return $this->nativeAgents->fileChangesOf($key);
        }

        return self::workRunsOf($agent)
            ->map($this->runs->fileChangesOf(...))
            ->getOrElse([]);
    }

    /**
     * The one tool the child agent used for its work in the request; none for a request of another agent or other work.
     *
     * @param  AgentResource  $agent
     * @param  string  $requestId
     * @return Option<DriverRunToolCall>
     */
    public function toolCallOf(AgentResource $agent, string $requestId): Option
    {
        foreach ($agent->nativeKey as $key) {
            return $this->nativeAgents->toolCallOf($key, $requestId);
        }

        return self::workRunsOf($agent)->flatMap($this->runs->toolCallOf(?, ToolType::cases(), $requestId));
    }

    /**
     * The runs in which the child agent does the work it was given; none for an agent that was given none.
     *
     * @param  AgentResource  $agent
     * @return Option<DriverRunFilters>
     */
    private static function workRunsOf(AgentResource $agent): Option
    {
        return AgentAssignment::query()->forChildren([$agent->id])->option()
            ->map(static fn (AgentAssignment $work): string => InboxSubject::of($work->inbox_id))
            ->map(DriverRunFilters::byActors($agent->actorId)->forSubjects(...));
    }

    /**
     * How far the native children among the agents are.
     *
     * @param  Collection<int, Agent>  $agents
     * @return array<string, WorkProgress>
     */
    private function nativeProgressOf(Collection $agents): array
    {
        $children = $agents->filter(static fn (Agent $agent): bool => $agent->isNative())
            ->load('nativeOccurrence')->whereNotNull('nativeOccurrence');

        $keys = $children->map(self::nativeKeyOf(...))->values()->all();
        $reports = $this->nativeAgents->reportsOf($keys);
        $progress = [];

        foreach ($children as $child) {
            $report = $reports[self::nativeKeyOf($child)];

            $progress[$child->id] = WorkProgress::ofNative($child->nativeOccurrence, $report);
        }

        return $progress;
    }

    /**
     * How far the journal child agents among the agents are.
     *
     * @param  Collection<int, Agent>  $agents
     * @param  Option<list<string>>  $waiting  actors already found to be waiting
     * @return array<string, WorkProgress>
     */
    private function journalProgressOf(Collection $agents, Option $waiting = new None()): array
    {
        $agentIds = $agents->pluck('id')->values()->all();
        $byId = $agents->keyBy('id');

        $assignments = AgentAssignment::query()
            ->forChildren($agentIds)
            ->withJobStart()
            ->get()
            ->load('newestMessage');

        $this->loadProgressMessages($assignments);

        if ($assignments->isEmpty()) {
            return [];
        }

        $actorIds = $assignments->pluck('child_actor_id')->values()->all();
        $waitingActorIds = $waiting->getOrCall(fn (): array => $this->waitingActorIds($actorIds));

        $newestRuns = $this->newestRunsOf($assignments);
        $starting = $this->startingAmong($assignments, $newestRuns);

        $workingChildren = $this->workingChildrenOf($assignments->filter(
            static fn (AgentAssignment $work): bool => self::mayWaitForChild($work, self::runOf($work, $newestRuns)),
        ));

        $waits = $this->waitsOf($assignments->whereIn('child_actor_id', $waitingActorIds), $byId);
        $remarked = $this->readRemarked($assignments, $newestRuns);
        $progress = [];
        $runIds = [];

        foreach ($assignments as $assignment) {
            $childId = $assignment->child_id;
            $run = self::runOf($assignment, $newestRuns);

            $progress[$childId] = $this->assignmentProgress(
                $assignment,
                $byId[$childId],
                $waits,
                in_array($assignment->id, $starting, true),
                $run,
                Option::fromArraysValue($workingChildren, $childId),
                in_array($assignment->id, $remarked, true),
            );

            foreach ($run->filter(static fn (): bool => $progress[$childId]->isRunning()) as $working) {
                $runIds[$childId] = $working->id;
            }
        }

        return $this->withCurrentTools($progress, $runIds);
    }

    /**
     * Loads only the briefs and quoted reports that the assignments still need.
     *
     * @param  Collection<int, AgentAssignment>  $assignments
     */
    private function loadProgressMessages(Collection $assignments): void
    {
        foreach ($assignments as $assignment) {
            $assignment->reuseNewestMessageAsBrief();
        }

        $assignments->loadMissing('message');

        $quoted = $assignments->filter(
            static fn (AgentAssignment $assignment): bool => $assignment->needsQuotedReport(),
        )
            ->pluck('newestMessage')->all();

        new Collection($quoted)->load('repliesToMessage');
    }

    /**
     * The progress of the child agents with the sort of tool each uses now, read for all of them at once.
     *
     * @param  array<string, WorkProgress>  $progress
     * @param  array<string, string>  $runIds  the run each child agent works in, by the child agent
     * @return array<string, WorkProgress>
     */
    private function withCurrentTools(array $progress, array $runIds): array
    {
        if ($runIds === []) {
            return $progress;
        }

        $tools = $this->runs->currentToolsOf(array_values($runIds));

        foreach ($runIds as $childId => $runId) {
            foreach (Option::fromArraysValue($tools, $runId) as $tool) {
                $progress[$childId] = $progress[$childId]->usingTool($tool);
            }
        }

        return $progress;
    }

    /**
     * The newest run of each child on its work, by the child's actor and the subject of the work.
     *
     * @param  Collection<int, AgentAssignment>  $assignments
     * @return array<string, array<string, DriverRunContract>>
     */
    private function newestRunsOf(Collection $assignments): array
    {
        if ($assignments->isEmpty()) {
            return [];
        }

        $actorIds = $assignments->pluck('child_actor_id')->values()->all();
        $subjects = $assignments->pluck('inbox_id')->map(InboxSubject::of(...))->values()->all();
        $runs = [];

        foreach ($this->runs->findMany(DriverRunFilters::newestOfEach($actorIds, $subjects)->withActivity()) as $run) {
            $runs[$run->actorId][$run->subject] = $run;
        }

        return $runs;
    }

    /**
     * The newest run of the child on the assignment; none when that ended before the newest message came.
     *
     * @param  AgentAssignment  $assignment
     * @param  array<string, array<string, DriverRunContract>>  $newestRuns
     * @return Option<DriverRunContract>
     */
    private static function runOf(AgentAssignment $assignment, array $newestRuns): Option
    {
        // A run keeps whole seconds and a message the moment within one, so a run of the same second counts as after it.
        $messageAt = self::newestMessageAt($assignment)->toImmutable()->startOfSecond();
        $run = $newestRuns[$assignment->child_actor_id][InboxSubject::of($assignment->inbox_id)] ?? null;

        return Option::fromValue($run)->filter(
            static fn (
                DriverRunContract $run,
            ): bool => $run->isActive() || $run->updatedAt->greaterThanOrEqualTo($messageAt),
        );
    }

    /**
     * When the newest message about the assignment was written, or when it was given without one.
     */
    private static function newestMessageAt(AgentAssignment $assignment): CarbonInterface
    {
        return $assignment->newestMessage->created_at ?? $assignment->created_at;
    }

    /**
     * How far the child is on its own turn in the inbox of the assignment.
     *
     * @param  AgentAssignment  $assignment
     * @param  Agent  $child
     * @param  AssignmentWaits  $waits  what those that may wait are waiting on
     * @param  bool  $isStarting  whether a child without a run and a report still comes
     * @param  Option<DriverRunContract>  $run
     * @param  Option<Agent>  $workingChild  an agent the child started for the work that is still at it
     * @param  bool  $isRemarked  whether the child only read a remark after its report
     * @return WorkProgress
     */
    private function assignmentProgress(
        AgentAssignment $assignment,
        Agent $child,
        AssignmentWaits $waits,
        bool $isStarting,
        Option $run = new None(),
        Option $workingChild = new None(),
        bool $isRemarked = false,
    ): WorkProgress {
        $messageAt = self::newestMessageAt($assignment);
        $waitingFor = $this->waitingFor($assignment, $child, $waits, $run, $workingChild);
        $report = $isRemarked ? $assignment->earlierReport() : $assignment->result();
        $status = $this->assignmentStatus($run, $waitingFor->isDefined(), $isStarting, $report->isDefined());
        $stoppedBecause = Option::when($status->is(WorkStatus::Stopped), self::whyStopped($child, $run));

        $changedAt = $run->map(static fn (DriverRunContract $run): CarbonImmutable => $run->lastActiveAt())
            ->getOrElse($messageAt->toImmutable());

        return WorkProgress::ofJournal(
            $assignment,
            $status,
            $changedAt,
            $waitingFor,
            $report,
            $stoppedBecause,
        );
    }

    /**
     * The current stage of the assignment, taking the end of the run and its report into account.
     *
     * @param  Option<DriverRunContract>  $run
     * @param  bool  $isWaiting
     * @param  bool  $isStarting  whether a child without a run and a report still comes
     * @param  bool  $hasReported  whether its report still answers the work
     * @return WorkStatus
     */
    private function assignmentStatus(
        Option $run,
        bool $isWaiting,
        bool $isStarting,
        bool $hasReported,
    ): WorkStatus {
        if ($isWaiting) {
            return WorkStatus::Waiting;
        }

        foreach ($run->filter(self::isInTurn(...)) as $turn) {
            if ($turn->hasCalled()) {
                return WorkStatus::Running;
            }

            return WorkStatus::Starting;
        }

        // How the turn ended counts before a report, which may be of an earlier turn or written halfway.
        if ($run->filter(self::isCutShort(...))->isDefined()) {
            return WorkStatus::Stopped;
        }

        if ($hasReported) {
            return WorkStatus::Finished;
        }

        if ($run->isDefined()) {
            // An open run between two turns has something still to come, so its next turn is on its way.
            if ($run->get()->isActive()) {
                return WorkStatus::Running;
            }

            if ($run->get()->isStopRequested) {
                return WorkStatus::Interrupted;
            }

            return WorkStatus::Stopped;
        }

        if ($isStarting) {
            return WorkStatus::Starting;
        }

        return WorkStatus::Interrupted;
    }

    /**
     * Why stopped work stands: the agent above stopped it, its turn was cut off, or it ended without a report.
     *
     * @param  Agent  $child
     * @param  Option<DriverRunContract>  $run
     * @return StoppedBecause
     */
    private static function whyStopped(Agent $child, Option $run = new None()): StoppedBecause
    {
        $isFromAbove = $child->stopped_with_actor_id->isDefined()
            || $run->filter(self::isPaused(...))->isDefined();

        return match (true) {
            $isFromAbove => StoppedBecause::ParentStopped,
            $run->filter(self::isCutShort(...))->isDefined() => StoppedBecause::CutOff,
            default => StoppedBecause::NoReport,
        };
    }

    /**
     * Whether the agent above stopped the turn of the run, so it goes on with that one.
     */
    private static function isPaused(DriverRunContract $run): bool
    {
        return $run->isStopRequested && $run->stoppedWork === StoppedWork::Paused;
    }

    /**
     * Whether the turn of the run was cut short.
     */
    private static function isCutShort(DriverRunContract $run): bool
    {
        return $run->isCutShort;
    }

    /**
     * The ids of the assignments whose child only read a remark after its report, such as a thank-you: its turn ended
     * without doing any work. Their earlier reports are read for all of them at once, and none when there are none.
     *
     * @param  Collection<int, AgentAssignment>  $assignments
     * @param  array<string, array<string, DriverRunContract>>  $newestRuns
     * @return list<string>
     */
    private function readRemarked(Collection $assignments, array $newestRuns): array
    {
        $quiet = $assignments->filter(
            static fn (AgentAssignment $work): bool => $work->result()->isEmpty()
                && $work->endsOnRemark()
                && self::runOf($work, $newestRuns)->filter(self::isIdle(...))->isDefined(),
        );

        if ($quiet->isEmpty()) {
            return [];
        }

        $actorIds = $quiet->pluck('child_actor_id')->values()->all();

        $quiet->load(['messages' => static fn (HasMany $messages): HasMany => $messages
            ->whereIn('actor_id', $actorIds)
            ->distinct(['inbox_id'])
            ->orderBy('inbox_id')
            ->orderByDesc('number')]);

        return $quiet->filter(static fn (AgentAssignment $work): bool => $work->earlierReport()->isDefined())
            ->pluck('id')->values()->all();
    }

    /**
     * Whether the run ended, or stands between turns, after a turn that did no work.
     */
    private static function isIdle(DriverRunContract $run): bool
    {
        return ! $run->isCutShort && ! self::isInTurn($run) && ! $run->hasDoneWork();
    }

    /**
     * The ids of the assignments that have no run and no report yet and whose child still comes: its start did not fail
     * and the work stands. Read for all of them at once, as many children often start together.
     *
     * @param  Collection<int, AgentAssignment>  $assignments
     * @param  array<string, array<string, DriverRunContract>>  $newestRuns
     * @return list<string>
     */
    private function startingAmong(Collection $assignments, array $newestRuns): array
    {
        $unstarted = $assignments
            ->filter(static fn (AgentAssignment $work): bool => self::runOf($work, $newestRuns)->isEmpty())
            ->filter(static fn (AgentAssignment $work): bool => $work->result()->isEmpty());

        $actorIds = $unstarted->pluck('child_actor_id')->values()->all();
        $inboxIds = $unstarted->pluck('inbox_id')->values()->all();
        $failed = $this->starts->failedAmong($actorIds, $inboxIds);

        $tried = $unstarted->reject(self::hasFailedStart(?, $failed));

        return $this->assignments->openAmong($tried);
    }

    /**
     * Whether this run has a turn that can still produce a report, or is a terminal whose first turn is still to come.
     */
    private static function isInTurn(DriverRunContract $run): bool
    {
        return $run->isInTurn || (! $run->isEnded && ! $run->hasCalled());
    }

    /**
     * The reason the child is waiting on this assignment, if any.
     *
     * @param  AgentAssignment  $assignment
     * @param  Agent  $child
     * @param  AssignmentWaits  $waits  what those that may wait are waiting on
     * @param  Option<DriverRunContract>  $run
     * @param  Option<Agent>  $workingChild  an agent the child started for the work that is still at it
     * @return Option<WorkWait>
     */
    private function waitingFor(
        AgentAssignment $assignment,
        Agent $child,
        AssignmentWaits $waits,
        Option $run = new None(),
        Option $workingChild = new None(),
    ): Option {
        // Nobody starts a child agent of a closed terminal for the news.
        $isClosed = $run
            ->filter(static fn (DriverRunContract $last): bool => $last->isEnded && $last->spansItsWork())
            ->isDefined();

        if (self::isWaitingForProcess($child, $assignment->inbox_id, $isClosed, $waits)) {
            return new Some(new WorkWait(__('agents.work_status.wait.process')));
        }

        if ($run->filter(self::isInTurn(...))->isDefined()) {
            return new None();
        }

        if (self::isAsking($child, $assignment->inbox_id, $waits)) {
            return new Some(new WorkWait(self::waitingForUser($child, $assignment->inbox_id, $waits), isForUser: true));
        }

        return $workingChild->map(static fn (Agent $awaited): WorkWait => new WorkWait(
            __('agents.work_status.wait.agent', ['name' => $awaited->name]),
            agentId: new Some($awaited->id),
        ));
    }

    /**
     * Whether the child can wait for an agent it started: it is in no turn, and did not report yet.
     *
     * @param  AgentAssignment  $assignment
     * @param  Option<DriverRunContract>  $run
     * @return bool
     */
    private static function mayWaitForChild(AgentAssignment $assignment, Option $run = new None()): bool
    {
        return $assignment->result()->isEmpty() && $run->filter(self::isInTurn(...))->isEmpty();
    }

    /**
     * An agent that is still at work for each of the assignments, by the id of the agent that started it. How
     * far they are is read for all of them at once.
     *
     * @param  Collection<int, AgentAssignment>  $assignments
     * @return array<string, Agent>
     */
    private function workingChildrenOf(Collection $assignments): array
    {
        if ($assignments->isEmpty()) {
            return [];
        }

        $parentIds = $assignments->pluck('child_id')->values()->all();

        $query = Agent::query()->whereIn('parent_id', $parentIds)->whereExists(
            static fn (Query\Builder $work): Query\Builder => $work->from('agent_assignments as parent_work')
                ->whereIn('parent_work.child_id', $parentIds)
                ->whereColumn('parent_work.child_id', 'agents.parent_id')
                ->whereRaw("agents.origin_subject = 'inbox:' || parent_work.inbox_id"),
        );

        $actorIds = $query->clone()->textsOf('actor_id');
        $waiting = $this->waitingActorIds($actorIds);
        $recent = CarbonImmutable::now()->subDay();

        $query->where(static fn (Builder $agents): Builder => $agents
            ->possiblyAtWork($waiting)->orWhere->wroteSince($recent));

        $working = [];

        foreach ($query->inPartsById()->chunk(QueryLimit::RECORD_LIMIT) as $part) {
            $children = new Collection($part->all());
            $progress = $this->progressOf($children);

            foreach ($children as $child) {
                if (isset($progress[$child->id]) && ! $progress[$child->id]->status->isOver()) {
                    $working[$child->parent_id->get()] ??= $child;
                }
            }
        }

        return $working;
    }

    /**
     * What the agents of the assignments wait on, read for all of them at once.
     *
     * @param  Collection<int, AgentAssignment>  $assignments  those of the agents that may wait
     * @param  Collection<string, Agent>  $children  by id
     * @return AssignmentWaits
     */
    private function waitsOf(Collection $assignments, Collection $children): AssignmentWaits
    {
        if ($assignments->isEmpty()) {
            return new AssignmentWaits();
        }

        $actorIds = $assignments->pluck('child_actor_id')->unique()->values()->all();
        $waitingStates = $this->frames->statesLikeEach($actorIds, WaitingState::class);
        $processWaits = array_map(self::processWaitsAmong(...), $waitingStates);
        $askedInboxIds = [];

        foreach ($this->waitSources() as $source) {
            foreach ($source->askedInboxIds($actorIds) as $actorId => $inboxIds) {
                $askedInboxIds[$actorId] = [...$askedInboxIds[$actorId] ?? [], ...$inboxIds];
            }
        }

        $asked = $assignments->filter(static fn (AgentAssignment $work): bool => in_array(
            $work->inbox_id,
            $askedInboxIds[$work->child_actor_id] ?? [],
            true,
        ));

        $ownedInboxIds = [];

        foreach ($asked as $work) {
            $origin = self::originInboxOf($children[$work->child_id]);

            array_push($ownedInboxIds, $work->inbox_id, ...$origin);
        }

        $ownerNames = $this->ownerInboxes->ownerNamesOf(array_values(array_unique($ownedInboxIds)));

        return new AssignmentWaits($processWaits, $askedInboxIds, $ownerNames);
    }

    /**
     * Those of the states that wait for a process.
     *
     * @param  list<ActorState>  $states
     * @return list<WaitingState>
     */
    private static function processWaitsAmong(array $states): array
    {
        return array_values(array_filter(
            $states,
            static fn (ActorState $state): bool => $state instanceof WaitingState,
        ));
    }

    /**
     * The inbox the child was started from; none for one started elsewhere.
     *
     * @param  Agent  $child
     * @return Option<string>
     */
    private static function originInboxOf(Agent $child): Option
    {
        return $child->origin_subject->flatMap(InboxSubject::inboxIdOf(...));
    }

    /**
     * Whether the child agent waits in the inbox for a process that goes on, or for the news of its end in an open
     * terminal.
     */
    private static function isWaitingForProcess(
        Agent $child,
        string $inboxId,
        bool $isClosed,
        AssignmentWaits $waits,
    ): bool {
        return array_any(
            $waits->processWaits[$child->actorId()] ?? [],
            static fn (WaitingState $state): bool => $state->isWaitingIn($inboxId)
                && (! $state->hasProcessEnded || ! $isClosed),
        );
    }

    /**
     * Whether a user owes the child an answer in the inbox.
     */
    private static function isAsking(Agent $child, string $inboxId, AssignmentWaits $waits): bool
    {
        return in_array($inboxId, $waits->askedInboxIds[$child->actorId()] ?? [], true);
    }

    /**
     * Who can answer a question that came from the assignment.
     */
    private static function waitingForUser(Agent $child, string $inboxId, AssignmentWaits $waits): string
    {
        $owner = self::originInboxOf($child)
            ->flatMap(static fn (string $origin): Option => Option::fromArraysValue($waits->ownerNames, $origin));

        if ($owner->isEmpty()) {
            $owner = Option::fromArraysValue($waits->ownerNames, $inboxId);
        }

        return $owner->map(static fn (string $name): string => __('agents.work_status.wait.agent', ['name' => $name]))
            ->getOrElse(__('agents.work_status.wait.user'));
    }

    /**
     * The installed domains that report a wait for a user.
     *
     * @return list<WorkWaitSource>
     */
    private function waitSources(): array
    {
        return $this->journal->extensions()->implementing(WorkWaitSource::class)->make();
    }

    /**
     * The key the driver reports the native child by.
     */
    private static function nativeKeyOf(Agent $child): string
    {
        return $child->native_key->get();
    }

    /**
     * Whether the start of the work failed for its inbox.
     *
     * @param  AgentAssignment  $work
     * @param  array<string, array<array-key, string>>  $failed
     * @return bool
     */
    private static function hasFailedStart(AgentAssignment $work, array $failed): bool
    {
        return Option::fromArraysValue($failed, $work->child_actor_id)
            ->filter(static fn (array $inboxIds): bool => in_array($work->inbox_id, $inboxIds, true))
            ->isDefined();
    }
}
