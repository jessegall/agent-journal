<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Contracts\NativeSubagentReader;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Engine\States\Contracts\KnownFrameReader;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Contracts\SubagentWaitSource;
use Domain\Core\Agents\Dto\SubagentActivity;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Dto\SubagentWait;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Messages\AssignmentReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\WaitingState;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads how far subagents are and what they did: a native child from the runs of its host, a journal subagent from the
 * inbox of its assignment and its own runs there.
 */
final readonly class SubagentProgressReader
{
    public function __construct(
        private NativeSubagentReader $nativeSubagents,
        private DriverRunStore $runs,
        private KnownFrameReader $frames,
        private AssignmentReader $assignments,
        private AgentStartsReader $starts,
        private Journal $journal,
        private OwnerInboxReader $ownerInboxes,
    ) {}

    /**
     * How far each of the subagents is, by its id; an agent that is no subagent is left out.
     *
     * @param  Collection<int, Agent>  $agents
     * @return array<string, SubagentProgress>
     */
    public function progressOf(Collection $agents): array
    {
        if ($agents->isEmpty()) {
            return [];
        }

        return [...$this->nativeProgressOf($agents), ...$this->journalProgressOf($agents)];
    }

    /**
     * How far each subagent is that starts, works or waits among those started in the subject and those they started
     * themselves, by its id.
     *
     * @param  string  $subject
     * @return array<string, SubagentProgress>
     */
    public function atWorkUnder(string $subject): array
    {
        return self::withoutOver($this->possiblyAtWorkUnder($subject));
    }

    /**
     * How far each subagent is that starts, works or waits among those the query keeps, by its id.
     *
     * @param  ModelQuery<Agent>  $agents
     * @return array<string, SubagentProgress>
     */
    public function atWorkAmong(ModelQuery $agents): array
    {
        return self::withoutOver($this->possiblyAtWorkAmong($agents));
    }

    /**
     * How far each subagent is that is not over for sure among those started in the subject and those they started
     * themselves, by its id. The others are left out first, as reading how far one is takes a few queries.
     *
     * @param  string  $subject
     * @return array<string, SubagentProgress>
     */
    public function possiblyAtWorkUnder(string $subject): array
    {
        return $this->possiblyAtWorkAmong(Agent::query()->underSubject($subject)->undismissed());
    }

    /**
     * How far each subagent is that is not over for sure among those the query keeps, by its id.
     *
     * @param  ModelQuery<Agent>  $agents
     * @return array<string, SubagentProgress>
     */
    private function possiblyAtWorkAmong(ModelQuery $agents): array
    {
        $actorIds = $agents->clone()->textsOf('actor_id');

        if ($actorIds === []) {
            return [];
        }

        return $this->progressOf($agents->clone()->possiblyAtWork($this->waitingActorIds($actorIds))->get());
    }

    /**
     * The progress of those whose work is not over.
     *
     * @param  array<string, SubagentProgress>  $progress
     * @return array<string, SubagentProgress>
     */
    private static function withoutOver(array $progress): array
    {
        return array_filter($progress, static fn (SubagentProgress $found): bool => ! $found->status->isOver());
    }

    /**
     * Which of the actors wait for a process or for a user, by their ids.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function waitingActorIds(array $actorIds): array
    {
        $waiting = $this->frames->holdersOf(WaitingState::class, $actorIds);

        foreach ($this->waitSources() as $source) {
            array_push($waiting, ...$source->waitingActorIds($actorIds));
        }

        return array_values(array_unique($waiting));
    }

    /**
     * The tools the subagent itself used for its work and the files it changed, without those of the agent that started
     * it and those of other work it did.
     */
    public function activityOf(AgentResource $agent): SubagentActivity
    {
        foreach ($agent->nativeKey as $key) {
            return new SubagentActivity($this->nativeSubagents->toolCallsOf($key), $this->fileChangesOf($agent));
        }

        foreach (self::subjectOf($agent) as $subject) {
            return new SubagentActivity(
                $this->runs->toolCallsOfActor($agent->actorId, $subject),
                $this->fileChangesOf($agent),
            );
        }

        return new SubagentActivity([], []);
    }

    /**
     * The files the subagent changed for its work, without reading the tools it used.
     *
     * @param  AgentResource  $agent
     * @return list<DriverRunFileChangeResource>
     */
    public function fileChangesOf(AgentResource $agent): array
    {
        foreach ($agent->nativeKey as $key) {
            return $this->nativeSubagents->fileChangesOf($key);
        }

        return self::subjectOf($agent)
            ->map(fn (string $subject): array => $this->runs->fileChangesOfActor($agent->actorId, $subject))
            ->getOrElse([]);
    }

    /**
     * The one tool the subagent used for its work in the request; none for a request of another agent or other work.
     *
     * @param  AgentResource  $agent
     * @param  string  $requestId
     * @return Option<DriverRunToolCall>
     */
    public function toolCallOf(AgentResource $agent, string $requestId): Option
    {
        foreach ($agent->nativeKey as $key) {
            return $this->nativeSubagents->toolCallOf($key, $requestId);
        }

        return self::subjectOf($agent)->flatMap(
            fn (string $subject): Option => $this->runs->toolCallOfActor($agent->actorId, $subject, $requestId),
        );
    }

    /**
     * What the runs of the subagent are about while it does the work it was given.
     *
     * @param  AgentResource  $agent
     * @return Option<string>
     */
    private static function subjectOf(AgentResource $agent): Option
    {
        return AgentAssignment::query()->forChildren([$agent->id])->option()
            ->map(static fn (AgentAssignment $work): string => InboxSubject::of($work->inbox_id));
    }

    /**
     * How far the native children among the agents are.
     *
     * @param  Collection<int, Agent>  $agents
     * @return array<string, SubagentProgress>
     */
    private function nativeProgressOf(Collection $agents): array
    {
        $children = $agents->load('nativeOccurrence')->whereNotNull('nativeOccurrence');
        $keys = $children->map(self::nativeKeyOf(...))->values()->all();
        $reports = $this->nativeSubagents->reportsOf($keys);
        $progress = [];

        foreach ($children as $child) {
            $report = $reports[self::nativeKeyOf($child)];

            $progress[$child->id] = SubagentProgress::ofNative($child->nativeOccurrence, $report);
        }

        return $progress;
    }

    /**
     * How far the journal subagents among the agents are.
     *
     * @param  Collection<int, Agent>  $agents
     * @return array<string, SubagentProgress>
     */
    private function journalProgressOf(Collection $agents): array
    {
        $agentIds = $agents->pluck('id')->values()->all();
        $byId = $agents->keyBy('id');
        $assignments = AgentAssignment::query()
            ->forChildren($agentIds)
            ->withJobStart()
            ->get()
            ->load(['message', 'newestMessage']);

        $waiting = $this->waitingActorIds($assignments->pluck('child_actor_id')->values()->all());

        $newestRuns = $this->newestRunsOf($assignments);

        $progress = [];
        $runIds = [];

        foreach ($assignments as $assignment) {
            $childId = $assignment->child_id;
            $run = self::runOf($assignment, $newestRuns);
            $mayWait = in_array($assignment->child_actor_id, $waiting, true);

            $progress[$childId] = $this->assignmentProgress($assignment, $byId[$childId], $run, $mayWait);

            foreach ($run->filter(static fn (): bool => $progress[$childId]->isRunning()) as $working) {
                $runIds[$childId] = $working->id;
            }
        }

        return $this->withCurrentTools($progress, $runIds);
    }

    /**
     * The progress of the subagents with the sort of tool each uses now, read for all of them at once.
     *
     * @param  array<string, SubagentProgress>  $progress
     * @param  array<string, string>  $runIds  the run each subagent works in, by the subagent
     * @return array<string, SubagentProgress>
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
     * @return array<string, array<string, DriverRun>>
     */
    private function newestRunsOf(Collection $assignments): array
    {
        $actorIds = $assignments->pluck('child_actor_id')->values()->all();
        $subjects = $assignments->pluck('inbox_id')->map(InboxSubject::of(...))->values()->all();

        return $this->runs->newestRunsOf($actorIds, $subjects);
    }

    /**
     * The newest run of the child on the assignment; none when that ended before the newest message came.
     *
     * @param  AgentAssignment  $assignment
     * @param  array<string, array<string, DriverRun>>  $newestRuns
     * @return Option<DriverRun>
     */
    private static function runOf(AgentAssignment $assignment, array $newestRuns): Option
    {
        $messageAt = self::newestMessageAt($assignment);
        $run = $newestRuns[$assignment->child_actor_id][InboxSubject::of($assignment->inbox_id)] ?? null;

        return Option::fromValue($run)->filter(
            static fn (DriverRun $run): bool => $run->isActive() || $run->updated_at->greaterThanOrEqualTo($messageAt),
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
     * @param  Option<DriverRun>  $run
     * @param  bool  $mayWait  whether the child waits for a process or a user anywhere
     * @return SubagentProgress
     */
    private function assignmentProgress(
        AgentAssignment $assignment,
        Agent $child,
        Option $run,
        bool $mayWait,
    ): SubagentProgress {
        $subject = InboxSubject::of($assignment->inbox_id);
        $messageAt = self::newestMessageAt($assignment);
        $waitingFor = $this->waitingFor($assignment, $child, $subject, $run, $mayWait);
        $status = $this->assignmentStatus($assignment, $run, $waitingFor->isDefined());

        $changedAt = $run->map(static fn (DriverRun $run): CarbonImmutable => $run->lastActiveAt())
            ->getOrElse($messageAt->toImmutable());

        return SubagentProgress::ofJournal($assignment, $status, $changedAt, $waitingFor);
    }

    /**
     * The current stage of the assignment, taking the end of the run and its report into account.
     *
     * @param  AgentAssignment  $assignment
     * @param  Option<DriverRun>  $run
     * @param  bool  $isWaiting
     * @return SubagentStatus
     */
    private function assignmentStatus(AgentAssignment $assignment, Option $run, bool $isWaiting): SubagentStatus
    {
        if ($isWaiting) {
            return SubagentStatus::Waiting;
        }

        foreach ($run->filter(self::isInTurn(...)) as $turn) {
            if ($turn->hasNewestHookCalls()) {
                return SubagentStatus::Running;
            }

            return SubagentStatus::Starting;
        }

        if ($assignment->result()->isDefined()) {
            return SubagentStatus::Finished;
        }

        if ($run->isDefined()) {
            // An open run between two turns has something still to come, so its next turn is on its way.
            if ($run->get()->isActive()) {
                return SubagentStatus::Running;
            }

            if ($run->get()->is_stop_requested) {
                return SubagentStatus::Interrupted;
            }

            return SubagentStatus::Stopped;
        }

        if ($this->starts->hasFailed($assignment->child_actor_id, $assignment->inbox_id)) {
            return SubagentStatus::Interrupted;
        }

        if ($this->assignments->isOpen($assignment->asResource())) {
            return SubagentStatus::Starting;
        }

        return SubagentStatus::Interrupted;
    }

    /**
     * Whether this run has a turn that can still produce a report, or is a terminal whose first turn is still to come.
     */
    private static function isInTurn(DriverRun $run): bool
    {
        return $run->isTurnOpen() || (! $run->is_ended && ! $run->hasNewestHookCalls());
    }

    /**
     * The reason the child is waiting on this assignment, if any.
     *
     * @param  AgentAssignment  $assignment
     * @param  Agent  $child
     * @param  string  $subject
     * @param  Option<DriverRun>  $run
     * @param  bool  $mayWait  whether the child waits for a process or a user anywhere
     * @return Option<SubagentWait>
     */
    private function waitingFor(
        AgentAssignment $assignment,
        Agent $child,
        string $subject,
        Option $run,
        bool $mayWait,
    ): Option {
        // Nobody starts a subagent of a closed terminal for the news.
        $isClosed = $run
            ->filter(static fn (DriverRun $last): bool => $last->is_ended && $last->spansItsWork())
            ->isDefined();

        if ($mayWait && $this->isWaitingForProcess($child, $assignment->inbox_id, $isClosed)) {
            return new Some(new SubagentWait(__('agents.subagent_status.wait.process')));
        }

        if ($run->filter(self::isInTurn(...))->isDefined()) {
            return new None();
        }

        foreach ($mayWait ? $this->waitSources() : [] as $source) {
            if ($source->waitsForUser($child, $assignment->inbox_id)) {
                $words = $this->waitingForUser($child, $assignment->inbox_id);

                return new Some(new SubagentWait($words, isForUser: true));
            }
        }

        if ($assignment->result()->isDefined()) {
            return new None();
        }

        $children = $child->children()->inSubject($subject)->get();
        $progress = $this->progressOf($children);

        $working = $children->first(static fn (Agent $agent): bool => isset($progress[$agent->id])
            && ! $progress[$agent->id]->status->isOver());

        return Option::fromValue($working)
            ->map(static fn (Agent $agent): string => __('agents.subagent_status.wait.agent', ['name' => $agent->name]))
            ->map(static fn (string $words): SubagentWait => new SubagentWait($words));
    }

    /**
     * Whether the subagent waits in the inbox for a process that goes on, or for the news of its end in an open terminal.
     */
    private function isWaitingForProcess(Agent $child, string $inboxId, bool $isClosed): bool
    {
        foreach ($this->frames->statesOf($child) as $state) {
            $isWait = $state instanceof WaitingState && $state->isWaitingIn($inboxId);

            if ($isWait && (! $state->hasProcessEnded || ! $isClosed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Who can answer a question that came from the assignment.
     */
    private function waitingForUser(Agent $child, string $inboxId): string
    {
        $owner = $child->origin_subject
            ->flatMap(InboxSubject::inboxIdOf(...))
            ->flatMap($this->ownerInboxes->inboxOwnerOf(...));

        if ($owner->isEmpty()) {
            $owner = $this->ownerInboxes->inboxOwnerOf($inboxId);
        }

        return $owner->map(static fn (Actor $actor): string => __('agents.subagent_status.wait.agent', [
            'name' => $actor->name(),
        ]))
            ->getOrElse(__('agents.subagent_status.wait.user'));
    }

    /**
     * The installed domains that report a wait for a user.
     *
     * @return list<SubagentWaitSource>
     */
    private function waitSources(): array
    {
        return $this->journal->extensions()->implementing(SubagentWaitSource::class)->make();
    }

    /**
     * The key the driver reports the native child by.
     */
    private static function nativeKeyOf(Agent $child): string
    {
        return $child->native_key->get();
    }
}
