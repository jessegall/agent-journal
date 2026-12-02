<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Events\SubagentAssignmentCancelled;
use App\Agents\Events\SubagentAssignmentClosed;
use App\Agents\Events\SubagentBriefCharged;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The owner's leave for a root agent to delegate under one of the owner's messages, until its deadline or until it
 * closes; a root holds one open assignment at a time and keeps every closed one.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $root_agent_id
 * @property string $authorizing_message_id
 * @property CarbonImmutable $opened_at
 * @property CarbonImmutable $deadline_at
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $cancelled_at
 * @property int $starts_used
 *
 * @mixin \Eloquent
 */
final class SubagentAssignment extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const string CREATED_AT = 'opened_at';

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opened_at' => 'immutable_datetime',
            'deadline_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'starts_used' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Opens the owner's assignment of the root agent under the authorizing message, until the deadline.
     */
    public static function create(
        ActorReference $owner,
        Agent $root,
        string $authorizingMessageId,
        CarbonImmutable $deadline,
    ): self {
        $assignment = new self();
        $assignment->actor_type = $owner->type;
        $assignment->actor_id = $owner->id;
        $assignment->root_agent_id = $root->root_id;
        $assignment->authorizing_message_id = $authorizingMessageId;
        $assignment->deadline_at = $deadline;
        $assignment->starts_used = 0;
        $assignment->saveAndAssert();

        return $assignment;
    }

    // ----------[ Mutations ]----------

    /**
     * Closes the assignment: no job starts under it any more; one already closed stays as it closed.
     */
    public function close(CarbonImmutable $at): void
    {
        if ($this->closed_at !== null) {
            return;
        }

        $this->closed_at = $at;
        $this->saveAndAssert();
        $this->raise(new SubagentAssignmentClosed($this->id, $this->root_agent_id));
    }

    /**
     * Cancels the assignment: it closes, and its open jobs are to be stopped rather than finished; one already
     * cancelled stays as it was.
     */
    public function cancel(CarbonImmutable $at): void
    {
        if ($this->cancelled_at !== null) {
            return;
        }

        $this->closed_at ??= $at;
        $this->cancelled_at = $at;
        $this->saveAndAssert();
        $this->raise(new SubagentAssignmentCancelled($this->id, $this->root_agent_id));
    }

    /**
     * Counts one more brief sent under the assignment.
     */
    public function chargeBrief(): void
    {
        $this->starts_used++;
        $this->saveAndAssert();
        $this->raise(new SubagentBriefCharged($this->id, $this->root_agent_id));
    }

    // ----------[ Predicates ]----------

    public function isOpenAt(CarbonImmutable $moment): bool
    {
        return $this->closed_at === null && $moment->isBefore($this->deadline_at);
    }

    // ----------[ Queries ]----------

    /**
     * The assignment the owner already made for the root under this message, so authorizing again answers it.
     */
    public static function findOfRootAndMessage(string $agentId, string $messageId): self|null
    {
        return self::query()->ofRoot($agentId)->authorizedBy($messageId)->first();
    }

    /**
     * The root's one open assignment, locked until the change in hand commits.
     */
    public static function findLockedOpenOf(string $agentId): self|null
    {
        return self::query()->ofRoot($agentId)->stillOpen()->lockForUpdate()->first();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRoot(Builder $query, string $agentId): void
    {
        $query->where('root_agent_id', $agentId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function authorizedBy(Builder $query, string $messageId): void
    {
        $query->where('authorizing_message_id', $messageId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function stillOpen(Builder $query): void
    {
        $query->whereNull('closed_at');
    }

    /**
     * Only the ids of the assignments, to filter another query by.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ids(Builder $query): void
    {
        $query->select('id');
    }
}
