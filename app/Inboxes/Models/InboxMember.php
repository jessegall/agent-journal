<?php

declare(strict_types=1);

namespace App\Inboxes\Models;

use App\Actors\ActorReference;
use App\Actors\Contracts\StoredActor;
use App\Inboxes\Dtos\InboxMembers;
use App\Inboxes\Events\InboxJoined;
use App\Inboxes\Events\InboxLeft;
use App\Inboxes\Resources\InboxMemberResource;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Messages\Contracts\MessageParticipant;
use App\Records\Contracts\ReadableModel;
use App\Support\Concerns\OrdersById;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_type
 * @property string $actor_id
 * @property CarbonImmutable $joined_at
 * @property CarbonImmutable|null $left_at
 *
 * @mixin \Eloquent
 */
final class InboxMember extends JournalModel implements ReadableModel
{
    use BoundedReads;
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
     * Attaches the actor to the inbox; an actor already attached stays as it is.
     */
    public static function create(string $inboxId, ActorReference $actor, CarbonImmutable $at): void
    {
        if (self::isAttached($inboxId, $actor)) {
            return;
        }

        $member = new self();
        $member->inbox_id = $inboxId;
        $member->actor_type = $actor->type;
        $member->actor_id = $actor->id;
        $member->joined_at = $at;
        $member->saveAndAssert();
        $member->raise(new InboxJoined($inboxId, $actor));
    }

    // ----------[ Mutations ]----------

    /**
     * Detaches the member from its inbox.
     */
    public function leave(CarbonImmutable $at): void
    {
        $this->left_at = $at;
        $this->save();
        $this->raise(new InboxLeft($this->inbox_id, ActorReference::fromStored($this->actor_type, $this->actor_id)));
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): InboxMemberResource
    {
        return InboxMemberResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The actor's active membership of the inbox; none when it is not attached.
     */
    public static function findActive(string $inboxId, ActorReference $actor): self|null
    {
        return self::query()->active()->ofActor($actor)->ofInbox($inboxId)->first();
    }

    /**
     * Whether the actor is attached to the inbox now.
     */
    public static function isAttached(string $inboxId, ActorReference $actor): bool
    {
        return self::query()->active()->ofActor($actor)->ofInbox($inboxId)->exists();
    }

    /**
     * Which of these membership rows are still active.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function resolveActiveIdsAmong(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_values(self::query()->active()->whereKey($ids)->pluck('id')->all());
    }

    /**
     * The actor's active membership of the inbox.
     *
     * @return Option<self>
     */
    public static function findActiveOf(string $inboxId, ActorReference $actor): Option
    {
        $inboxMember = self::query()->active()->ofInbox($inboxId)->ofActor($actor)->first();

        return Option::fromValue($inboxMember);
    }

    /**
     * Which of these inboxes the actor is attached to now.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function resolveAttachedInboxIdsAmong(ActorReference $actor, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_values(self::query()->active()->ofActor($actor)->ofInboxes($ids)->pluck('inbox_id')->all());
    }

    /**
     * The actors attached to the inbox now.
     *
     * @return list<ActorReference>
     */
    public static function resolveActiveActorsOf(string $inboxId): array
    {
        $members = self::query()->active()->ofInbox($inboxId)->oldestFirst()->get();

        $actors = $members->map(
            fn (self $member) => ActorReference::fromStored($member->actor_type, $member->actor_id),
        );

        return array_values($actors->all());
    }

    /**
     * The actors of one class attached to any of the inboxes now, each once.
     *
     * @param  list<string>  $inboxIds
     * @param  class-string<StoredActor>  $actorClass
     * @return list<ActorReference>
     */
    public static function resolveAttachedTo(array $inboxIds, string $actorClass): array
    {
        $type = ActorReference::storedTypeOf($actorClass);

        $actorIds = self::query()
            ->active()
            ->ofInboxes($inboxIds)
            ->ofActorType($type)
            ->pluck('actor_id')
            ->unique()
            ->all();

        $identities = array_map(fn (string $actorId) => ActorReference::fromStored($type, $actorId), $actorIds);

        return array_values($identities);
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
    protected function inboxIdsWithExactly(Builder $query, InboxMembers $members): void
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
    protected function ofActor(Builder $query, ActorReference $actor): void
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
    protected function ofInbox(Builder $query, string $inboxId): void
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
    protected function ofInboxes(Builder $query, array $ids): void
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
    protected function agentInboxIds(Builder $query): void
    {
        $query->select(['actor_id', 'inbox_id']);
    }
}
