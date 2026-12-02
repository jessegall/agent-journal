<?php

declare(strict_types=1);

namespace App\Models\Agents;

use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Exceptions\SubagentJobClosed;
use App\Agents\Values\AdmittedSubagentPolicy;
use App\Agents\Values\SubagentOutcome;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Events\Agents\SubagentJobSettled;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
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
 * @property CarbonImmutable|null $settled_at
 * @property CarbonImmutable|null $acknowledged_at
 * @property string $delivery_key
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
        $this->saveAndAssert();
        $this->raise(new SubagentJobSettled($this->id, $this->parent_agent_id, $this->child_agent_id));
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
}
