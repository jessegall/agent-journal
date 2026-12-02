<?php

declare(strict_types=1);

namespace App\Models\Agents;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Events\Agents\SubagentAssignmentClosed;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;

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
 * @property int $starts_used
 *
 * @mixin \Eloquent
 */
final class SubagentAssignment extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const null CREATED_AT = null;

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
        $assignment->opened_at = CarbonImmutable::now();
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

    // ----------[ Predicates ]----------

    public function isOpenAt(CarbonImmutable $moment): bool
    {
        return $this->closed_at === null && $moment->isBefore($this->deadline_at);
    }
}
