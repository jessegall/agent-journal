<?php

declare(strict_types=1);

namespace App\Inboxes\Models;

use App\Actors\ActorReference;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Events\InboxJoined;
use App\Inboxes\Events\InboxLeft;
use App\Inboxes\Resources\InboxMemberResource;
use App\Mcp\Concerns\Linkable;
use App\Messages\Contracts\MessageParticipant;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Support\Concerns\OrdersById;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_type
 * @property string $actor_id
 * @property CarbonImmutable $joined_at
 * @property CarbonImmutable|null $left_at
 * @property-read ActorReference $actor
 * @property-read Inbox $inbox
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
final class InboxMember extends JournalModel
{
    use Linkable;
    use OrdersById;

    /**
     * The most inboxes one read lists for an actor.
     */
    public const int ATTACHED_LIMIT = 100;

    public const string CREATED_AT = 'joined_at';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'joined_at' => 'immutable_datetime',
            'left_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Attaches the actor to the inbox; the caller has checked that it is not attached yet.
     */
    public static function create(string $inboxId, ActorReference $actor, CarbonImmutable $at): void
    {
        $member = new self();
        $member->inbox_id = $inboxId;
        $member->actor_type = $actor->type;
        $member->actor_id = $actor->id;
        $member->joined_at = $at;
        $member->saveAndAssert();
        $member->raise(new InboxJoined($inboxId, $actor));
    }

    /**
     * Detaches the member from its inbox.
     */
    public function leave(CarbonImmutable $at): void
    {
        $this->left_at = $at;
        $this->save();
        $this->raise(new InboxLeft($this->inbox_id, ActorReference::fromStored($this->actor_type, $this->actor_id)));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): InboxMemberResource
    {
        return InboxMemberResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The actor this membership belongs to.
     *
     * @return Attribute<ActorReference, never>
     */
    protected function actor(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->actor_type, $this->actor_id));
    }

    // ----------[ Scopes ]----------

    /**
     * The inboxes with this many active members, as a subquery of their ids.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inboxIdsWithMemberCount(Builder $query, int $count): void
    {
        $query->active()->select('inbox_id')->groupBy('inbox_id')->havingRaw('count(*) = ?', [$count]);
    }

    /**
     * The inboxes whose active members are exactly these, as a subquery of their ids.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inboxIdsWithExactly(Builder $query, InboxMemberGroup $members): void
    {
        $matches = [];
        $bindings = [];

        foreach ($members->actors as $actor) {
            $matches[] = '(actor_type = ? and actor_id = ?)';
            $bindings[] = $actor->type;
            $bindings[] = $actor->id;
        }

        $count = count($members->actors);

        $query->active()
            ->select('inbox_id')
            ->groupBy('inbox_id')
            ->havingRaw('count(*) = ?', [$count])
            ->havingRaw('sum(case when '.implode(' or ', $matches).' then 1 else 0 end) = ?', [...$bindings, $count]);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('left_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ownedBy(Builder $query, ActorReference $actor): void
    {
        $query->where($actor->asActorColumns());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofParticipant(Builder $query, MessageParticipant $participant): void
    {
        $query->where('actor_type', $participant->participantType())->where('actor_id', $participant->participantId());
    }

    /**
     * The inbox's members.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * The members of the inboxes.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function forInboxes(Builder $query, array $ids): void
    {
        $query->whereIn('inbox_id', $ids);
    }

    /**
     * The members of that actor type.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActorType(Builder $query, string $type): void
    {
        $query->where('actor_type', $type);
    }

    /**
     * The members in the order they joined, the first first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inJoinOrder(Builder $query): void
    {
        $query->orderBy('joined_at')->orderBy('id');
    }

    /**
     * Only the inbox of each row, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inboxIds(Builder $query): void
    {
        $query->select('inbox_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function actorInboxIds(Builder $query): void
    {
        $query->select(['actor_id', 'inbox_id']);
    }

    /**
     * The inbox the record belongs to.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }
}
