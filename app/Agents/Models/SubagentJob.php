<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Data\AdmittedSubagentPolicy;
use App\Agents\Dtos\SubagentOutcome;
use App\Agents\Dtos\SubagentPosition;
use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Events\SubagentJobAcknowledged;
use App\Agents\Events\SubagentJobCleanupFinished;
use App\Agents\Events\SubagentJobCleanupScheduled;
use App\Agents\Events\SubagentJobSessionOpened;
use App\Agents\Events\SubagentJobSessionStartScheduled;
use App\Agents\Events\SubagentJobSettled;
use App\Agents\Exceptions\SubagentJobClosed;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * One job a parent delegated to a child under an assignment: its brief, what it was admitted with and its absolute
 * deadline, then the one outcome it ended with; it outlives both agents' stacks.
 *
 * @property string $id
 * @property string $assignment_id
 * @property string|null $authorizing_parent_job_id
 * @property string $parent_agent_id
 * @property string $child_agent_id
 * @property string $issuing_session_id
 * @property string $inbox_id
 * @property string $brief_message_id
 * @property AdmittedSubagentPolicy $admitted_policy
 * @property SubagentOutcomeType|null $outcome
 * @property string|null $reason
 * @property string|null $report_message_id
 * @property CarbonImmutable $deadline_at
 * @property CarbonImmutable|null $launch_due_at
 * @property CarbonImmutable|null $cleanup_due_at
 * @property CarbonImmutable|null $settled_at
 * @property CarbonImmutable|null $acknowledged_at
 * @property string $delivery_key
 * @property CarbonImmutable $created_at
 *
 * @mixin \Eloquent
 */
final class SubagentJob extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'admitted_policy' => AdmittedSubagentPolicy::class,
            'outcome' => SubagentOutcomeType::class,
            'deadline_at' => 'immutable_datetime',
            'launch_due_at' => 'immutable_datetime',
            'cleanup_due_at' => 'immutable_datetime',
            'settled_at' => 'immutable_datetime',
            'acknowledged_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Records the job the parent's session delegates to the child under the assignment, with its brief in the pair's
     * inbox and what it was admitted with, until the deadline.
     */
    public static function create(
        SubagentAssignment $assignment,
        AgentSession $issuing,
        Agent $child,
        string $inboxId,
        string $briefMessageId,
        AdmittedSubagentPolicy $policy,
        CarbonImmutable $deadline,
    ): self {
        $job = new self();
        $job->assignment_id = $assignment->id;
        $job->parent_agent_id = $issuing->agent_id;
        $job->authorizing_parent_job_id = $issuing->subagent_job_id;
        $job->child_agent_id = $child->id;
        $job->issuing_session_id = $issuing->id;
        $job->inbox_id = $inboxId;
        $job->brief_message_id = $briefMessageId;
        $job->admitted_policy = $policy;
        $job->deadline_at = $deadline;
        $job->delivery_key = strtolower((string) Str::ulid());
        $job->saveAndAssert();

        return $job;
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the job with its one outcome; a job that already ended refuses another.
     *
     * @throws SubagentJobClosed
     */
    public function settle(SubagentOutcome $outcome, CarbonImmutable $at): void
    {
        $this->assertOpen();
        $this->outcome = $outcome->type;
        $this->reason = $outcome->reason;
        $this->report_message_id = $outcome->reportMessageId;
        $this->settled_at = $at;
        $this->launch_due_at = null;
        $this->cleanup_due_at = $at;
        $this->saveAndAssert();
        $this->raise(new SubagentJobSettled($this->id, $this->parent_agent_id, $this->child_agent_id));
    }

    /**
     * The parent read the job's outcome; a later read keeps the first moment.
     */
    public function acknowledge(CarbonImmutable $at): void
    {
        if ($this->acknowledged_at !== null) {
            return;
        }

        $this->acknowledged_at = $at;
        $this->saveAndAssert();
        $this->raise(new SubagentJobAcknowledged($this->id));
    }

    /**
     * Its child's session start is tried again at that moment, unless the session opened before.
     */
    public function scheduleSessionStart(CarbonImmutable $at): void
    {
        $this->launch_due_at = $at;
        $this->saveAndAssert();
        $this->raise(new SubagentJobSessionStartScheduled($this->id));
    }

    /**
     * Its child's session opened, so no start is due any more.
     */
    public function markSessionOpened(): void
    {
        $this->launch_due_at = null;
        $this->saveAndAssert();
        $this->raise(new SubagentJobSessionOpened($this->id));
    }

    /**
     * Its ended child's session is stopped again at that moment, unless the stop was confirmed before.
     */
    public function scheduleCleanup(CarbonImmutable $at): void
    {
        $this->cleanup_due_at = $at;
        $this->saveAndAssert();
        $this->raise(new SubagentJobCleanupScheduled($this->id));
    }

    /**
     * No session of its child runs any more, so no stop is due.
     */
    public function finishCleanup(): void
    {
        $this->cleanup_due_at = null;
        $this->saveAndAssert();
        $this->raise(new SubagentJobCleanupFinished($this->id));
    }

    // ----------[ Predicates ]----------

    public function isSettled(): bool
    {
        return $this->settled_at !== null;
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a job that already ended: its first outcome stands.
     *
     * @throws SubagentJobClosed
     */
    public function assertOpen(): void
    {
        if ($this->settled_at !== null) {
            throw SubagentJobClosed::forJob($this->id);
        }
    }

    // ----------[ Queries ]----------

    /**
     * The job of this id that has not ended yet.
     */
    public static function findOpen(string $id): self
    {
        return self::query()->whereKey($id)->open()->firstOrFail();
    }

    /**
     * The job of this id.
     */
    public static function findWithId(string $id): self
    {
        return self::query()->whereKey($id)->firstOrFail();
    }

    /**
     * The job of this id, locked until the change in hand commits.
     */
    public static function findLockedForUpdate(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    /**
     * The open job whose pair talks in this inbox and whose child is the agent, or null when the agent works on none
     * there.
     */
    public static function findOpenOfChildInInbox(string $agentId, string $inboxId): self|null
    {
        return self::query()->ofChild($agentId)->inInbox($inboxId)->open()->first();
    }

    /**
     * The open jobs whose deadline passed, oldest deadline first, at most the limit.
     *
     * @return list<self>
     */
    public static function findOverdue(CarbonImmutable $now, int $limit): array
    {
        return array_values(self::query()->open()->dueBy('deadline_at', $now)->limit($limit)->get()->all());
    }

    /**
     * The open jobs whose child's session start is due, earliest first, at most the limit.
     *
     * @return list<self>
     */
    public static function findDueSessionStarts(CarbonImmutable $now, int $limit): array
    {
        return array_values(self::query()->open()->dueBy('launch_due_at', $now)->limit($limit)->get()->all());
    }

    /**
     * The ended jobs whose child's session stop is due, earliest first, at most the limit.
     *
     * @return list<self>
     */
    public static function findDueCleanups(CarbonImmutable $now, int $limit): array
    {
        return array_values(self::query()->dueBy('cleanup_due_at', $now)->limit($limit)->get()->all());
    }

    /**
     * The open jobs of the assignment's tree, each locked until the change in hand commits.
     *
     * @return list<self>
     */
    public static function findLockedOpenOfAssignment(string $assignmentId): array
    {
        $jobs = self::query()->ofAssignment($assignmentId)->open()->inIdOrder()->lockForUpdate()->get();

        return array_values($jobs->all());
    }

    /**
     * The open jobs the agent delegated or works on, each locked until the change in hand commits.
     *
     * @return list<self>
     */
    public static function findLockedOpenOfAgent(string $agentId): array
    {
        return array_values(self::query()->ofAgent($agentId)->open()->inIdOrder()->lockForUpdate()->get()->all());
    }

    /**
     * Whether the job of this id ended; a job that is not there has not.
     */
    public static function isSettledWithId(string $id): bool
    {
        return self::query()->whereKey($id)->settled()->exists();
    }

    /**
     * A page of the jobs the parent delegated in the root's tree, oldest first, after the position.
     *
     * @return list<self>
     */
    public static function findPageOfParent(
        string $rootId,
        string $parentId,
        SubagentPosition $after,
        int $limit,
    ): array {
        $jobs = self::query()->inTreeOf($rootId)->ofParent($parentId)->afterPosition($after)->limit($limit)->get();

        return array_values($jobs->all());
    }

    /**
     * Whether the job of this id belongs to the root's tree.
     */
    public static function isInTreeOf(string $id, string $rootId): bool
    {
        return self::query()->whereKey($id)->inTreeOf($rootId)->exists();
    }

    /**
     * Whether the agent worked on jobs that all ended and were all cleaned up, so it can take another job.
     */
    public static function isIdleChild(string $agentId): bool
    {
        return self::isEndedChild($agentId) && ! self::query()->ofChild($agentId)->cleanupPending()->exists();
    }

    /**
     * Whether the agent worked on delegated jobs and every one of them ended.
     */
    public static function isEndedChild(string $agentId): bool
    {
        return self::query()->ofChild($agentId)->exists() && ! self::query()->ofChild($agentId)->open()->exists();
    }

    /**
     * How many jobs the parent delegated, ended or not.
     */
    public static function countOfParent(string $agentId): int
    {
        return self::query()->ofParent($agentId)->count();
    }

    /**
     * The open jobs delegated under this job, by the agent working on it, locked in id order.
     *
     * @return list<self>
     */
    public static function findLockedOpenNestedIn(string $jobId): array
    {
        return array_values(self::query()->nestedIn($jobId)->open()->inIdOrder()->lockForUpdate()->get()->all());
    }

    public static function hasOpenNestedIn(string $jobId): bool
    {
        return self::query()->nestedIn($jobId)->open()->exists();
    }

    /**
     * How many jobs the parent delegated that have not ended yet.
     */
    public static function countOpenOfParent(string $agentId): int
    {
        return self::query()->ofParent($agentId)->open()->count();
    }

    /**
     * How many jobs of the assignment's whole tree have not ended yet.
     */
    public static function countOpenOfAssignment(string $assignmentId): int
    {
        return self::query()->ofAssignment($assignmentId)->open()->count();
    }

    // ----------[ Scopes ]----------

    /**
     * Jobs that have not ended yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('settled_at');
    }

    /**
     * Jobs that ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function settled(Builder $query): void
    {
        $query->whereNotNull('settled_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function cleanupPending(Builder $query): void
    {
        $query->whereNotNull('cleanup_due_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function nestedIn(Builder $query, string $jobId): void
    {
        $query->where('authorizing_parent_job_id', $jobId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofParent(Builder $query, string $agentId): void
    {
        $query->where('parent_agent_id', $agentId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inTreeOf(Builder $query, string $rootId): void
    {
        $query->whereIn('assignment_id', SubagentAssignment::query()->ofRoot($rootId)->ids());
    }

    /**
     * Jobs made after the position, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function afterPosition(Builder $query, SubagentPosition $position): void
    {
        $at = $position->createdAt;

        $query->where(fn (Builder $later) => $later->laterThanPosition($at, $position))
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inIdOrder(Builder $query): void
    {
        $query->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dueBy(Builder $query, string $column, CarbonImmutable $now): void
    {
        $query->where($column, '<=', $now)->orderBy($column)->orderBy('id');
    }

    /**
     * Jobs the agent delegated or works on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $agentId): void
    {
        $query->where(
            fn (Builder $either) => $either->where('parent_agent_id', $agentId)->orWhere('child_agent_id', $agentId),
        );
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofChild(Builder $query, string $agentId): void
    {
        $query->where('child_agent_id', $agentId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAssignment(Builder $query, string $assignmentId): void
    {
        $query->where('assignment_id', $assignmentId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function laterThanPosition(Builder $query, CarbonImmutable $at, SubagentPosition $position): void
    {
        $query->where('created_at', '>', $at)
            ->orWhere(fn (Builder $same) => $same->where('created_at', $at)->where('id', '>', $position->jobId));
    }
}
