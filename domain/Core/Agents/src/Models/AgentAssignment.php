<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Actors\Contracts;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Events\SubagentAssigned;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Concerns\Api\AgentAssignmentRelationApi;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The receipt of work a parent gave a journal subagent: the original pair, the subject, the digests of the request
 * and the inbox and first message of the brief. It holds no work text and stays after either agent goes.
 *
 * @property string $id
 * @property string $parent_id
 * @property string $parent_actor_id
 * @property string $child_id
 * @property string $child_actor_id
 * @property string $subject
 * @property string $request_digest
 * @property string $input_digest
 * @property string $inbox_id
 * @property string $message_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Agent $child
 * @property-read Actor $childActor
 * @property-read Inbox $inbox
 * @property-read Message $message
 * @property-read Agent $parent
 * @property-read Actor $parentActor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forChildActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> forParent(Agent $parent)
 * @method static \App\Engine\Domains\ModelQuery<static> forParentActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forRequest(string $requestDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('agent_assignments')]
final class AgentAssignment extends RootModel
{
    use AgentAssignmentRelationApi;
    // ----------[ Constructors ]----------

    /**
     * The receipt of the work the parent gave the child, in the inbox whose first message is the brief.
     */
    public static function create(
        Agent $parent,
        Contracts\Actor $parentActor,
        Agent $child,
        Contracts\Actor $childActor,
        InboxResource $inbox,
        MessageResource $message,
        AssignmentReceiptData $data,
    ): self {
        $assignment = new self();

        $assignment->setParent($parent);
        $assignment->setParentActor($parentActor);
        $assignment->setChild($child);
        $assignment->setChildActor($childActor);
        $assignment->setInbox($inbox);
        $assignment->setMessage($message);

        $assignment->fillFromData($data);

        $assignment->save();

        $assignment->raise(new SubagentAssigned(
            $child->id,
            $child->actor_id,
            $child->number,
            $parent->actor_id,
            $inbox->id,
            $message->id,
            $message->number,
        ));

        return $assignment;
    }

    // ----------[ Relations ]----------

    /**
     * The agent that gave the work.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'parent_id');
    }

    /**
     * The agent that does the work.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'child_id');
    }

    /**
     * The parent actor of the agent assignment.
     *
     * @return BelongsTo<Actor, $this>
     */
    public function parentActor(): BelongsTo
    {
        return $this->belongsTo(Actor::class);
    }

    /**
     * The child actor of the agent assignment.
     *
     * @return BelongsTo<Actor, $this>
     */
    public function childActor(): BelongsTo
    {
        return $this->belongsTo(Actor::class);
    }

    /**
     * The inbox of the agent assignment.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * The message of the agent assignment.
     *
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the message of the writer in the inbox comes from the parent in this assignment's inbox.
     */
    public function isBriefedIn(string $inboxId, string $writerId): bool
    {
        return $this->inbox_id === $inboxId && $this->parent_actor_id === $writerId;
    }

    /**
     * Whether the child is still there as the subagent of the same parent; an agent deleted since leaves its actor, which
     * another agent may have taken.
     */
    public function hasOriginalAgents(): bool
    {
        $parentId = $this->findChild()->flatMap(static fn (Agent $child): Option => $child->parent_id);

        return $parentId->select($this->parent_id)->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The receipt again for a repeated request, refused when its key now names other work.
     */
    public function recall(AssignmentReceiptData $request): self
    {
        $this->assertSameRequest($request);

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AgentAssignmentResource
    {
        return AgentAssignmentResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a request whose key names other work than the first time.
     */
    private function assertSameRequest(AssignmentReceiptData $request): void
    {
        if (! $request->isForInput($this->input_digest)) {
            throw AgentRefused::keyReused();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the receipts of the parent agent.
     *
     * @param  Builder<self>  $query
     * @param  Agent  $parent
     */
    #[Scope]
    protected function forParent(Builder $query, Agent $parent): void
    {
        $query->where('parent_id', $parent->id);
    }

    /**
     * Limits the query to the receipt of the request.
     *
     * @param  Builder<self>  $query
     * @param  string  $requestDigest
     */
    #[Scope]
    protected function forRequest(Builder $query, string $requestDigest): void
    {
        $query->where('request_digest', $requestDigest);
    }

    /**
     * Limits the query to the receipt of the child.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forChildActor(Builder $query, string $actorId): void
    {
        $query->where('child_actor_id', $actorId);
    }

    /**
     * Limits the query to the receipts given by the parent.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forParentActor(Builder $query, string $actorId): void
    {
        $query->where('parent_actor_id', $actorId);
    }

    /**
     * Limits the query to the receipt of the work in the inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function forInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }
}
