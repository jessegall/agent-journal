<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Domains\ChildModel;
use Carbon\CarbonImmutable;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Events\InboxMemberHidden;
use Domain\Core\Inboxes\Events\InboxMemberOpened;
use Domain\Core\Inboxes\Models\Concerns\Api\InboxMemberRelationApi;
use Domain\Core\Inboxes\Resources\InboxMemberResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * An actor in an inbox.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property Carbon $created_at
 * @property bool $is_hidden
 * @property Carbon $opened_at
 * @property InboxAccess $access
 * @property-read Models\Actor $member
 * @property-read Inbox $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forMembersOf(string $inboxId, list<string> $exceptActorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string|list<string> $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> joinedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestShared(array<string, string> $companions)
 * @method static \App\Engine\Domains\ModelQuery<static> oldestWithUsers()
 * @method static \App\Engine\Domains\ModelQuery<static> onlyJoinedSecond()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withFullAccess()
 *
 * @mixin \Eloquent
 */
#[Table('inbox_members')]
final class InboxMember extends ChildModel
{
    use BelongsToOneActor;
    use InboxMemberRelationApi;

    public const string|null UPDATED_AT = null;

    /**
     * Preserves the instant this membership began when several members join in one second.
     */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'access' => InboxAccess::Full,
        'is_hidden' => false,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'access' => InboxAccess::class,
            'is_hidden' => 'boolean',
            'opened_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its inbox.
     */
    public static function create(Inbox $inbox, Actor $actor, InboxAccess $access = InboxAccess::Full): self
    {
        $member = new self();

        $member->setActor($actor);

        $member->setInbox($inbox);

        $member->access = $access;
        $member->opened_at = now();

        $member->save();

        return $member;
    }

    /**
     * Makes the actors the first members of the inbox, each a moment after the one before it, as they are listed in the
     * order they joined.
     *
     * @param  Inbox  $inbox
     * @param  list<string>  $actorIds
     */
    public static function createFor(Inbox $inbox, array $actorIds): void
    {
        $now = CarbonImmutable::now();
        $rows = [];

        foreach ($actorIds as $place => $actorId) {
            $joinedAt = $now->addMicroseconds($place);

            $rows[] = [
                'inbox_id' => $inbox->id,
                'actor_id' => $actorId,
                'opened_at' => $joinedAt,
                'created_at' => $joinedAt,
            ];
        }

        new self()->newQuery()->fillAndInsert($rows);
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the member another access.
     */
    public function changeAccess(InboxAccess $access): void
    {
        $this->access = $access;

        $this->save();
    }

    /**
     * Hides the inbox of each membership from the member's open inboxes, written together; one that is hidden already is
     * left as it is.
     *
     * @param  list<self>  $members
     */
    public static function hideAll(array $members): void
    {
        $shown = array_values(array_filter($members, static fn (self $member): bool => ! $member->is_hidden));

        if ($shown === []) {
            return;
        }

        new self()->newQuery()->whereKey(array_column($shown, 'id'))->update(['is_hidden' => true]);

        foreach ($shown as $member) {
            $member->is_hidden = true;

            $member->syncOriginal();

            $member->raise(new InboxMemberHidden($member->inbox_id, $member->actor_id));
        }
    }

    /**
     * Records that the member opened the inbox now, and shows it among the member's open inboxes again.
     */
    public function open(): void
    {
        $this->is_hidden = false;
        $this->opened_at = now();

        $this->save();

        $this->raise(new InboxMemberOpened($this->inbox_id, $this->actor_id));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Inbox, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }

    /**
     * Who is the member.
     *
     * @return BelongsTo<Models\Actor, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Models\Actor::class, 'actor_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): InboxMemberResource
    {
        return InboxMemberResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the newest active inbox shared by each actor and its companion.
     *
     * @param  Builder<self>  $query
     * @param  array<string, string>  $companions
     */
    #[Scope]
    protected function newestShared(Builder $query, array $companions): void
    {
        $query->select('inbox_members.*')
            ->join('inboxes', 'inboxes.id', '=', 'inbox_members.inbox_id')
            ->join('inbox_members as companions', 'companions.inbox_id', '=', 'inboxes.id')
            ->where('inboxes.is_archived', false)
            ->where(static function (Builder $pairs) use ($companions): void {
                foreach ($companions as $actorId => $companionId) {
                    $pairs->orWhere(static fn (Builder $pair): Builder => $pair
                        ->where('inbox_members.actor_id', $actorId)
                        ->where('companions.actor_id', $companionId));
                }
            })
            ->distinct('inbox_members.actor_id')
            ->orderBy('inbox_members.actor_id')
            ->orderByDesc('inboxes.created_at')
            ->orderByDesc('inboxes.id');
    }

    /**
     * Limits the query to the members of the inbox.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  $inboxId
     */
    #[Scope]
    protected function inInbox(Builder $query, string|array $inboxId): void
    {
        $query->whereIn('inbox_id', (array) $inboxId);
    }

    /**
     * Keeps one membership per actor, in the oldest inbox that has a user.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestWithUsers(Builder $query): void
    {
        $inboxes = Inbox::query()->withUsers()->select(['id', 'created_at']);

        $query->select('inbox_members.*')
            ->joinSub($inboxes, 'user_inboxes', 'inbox_members.inbox_id', '=', 'user_inboxes.id')
            ->distinct('inbox_members.actor_id')
            ->orderBy('inbox_members.actor_id')
            ->oldest('user_inboxes.created_at')
            ->orderBy('user_inboxes.id');
    }

    /**
     * Keeps the memberships of actors in the given inbox, excluding the named actors.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     * @param  list<string>  $exceptActorIds
     */
    #[Scope]
    protected function forMembersOf(Builder $query, string $inboxId, array $exceptActorIds): void
    {
        $members = self::queryUnder(Inbox::query())->inInbox($inboxId)
            ->whereNotIn('actor_id', $exceptActorIds)
            ->select('actor_id');

        $query->whereIn('inbox_members.actor_id', $members);
    }

    /**
     * The members in the order they joined.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function joinedFirst(Builder $query): void
    {
        $query->oldest()->orderBy('id');
    }

    /**
     * Keeps the members who take part, and do not only read along.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withFullAccess(Builder $query): void
    {
        $query->where('access', InboxAccess::Full);
    }

    /**
     * Reads of each membership only the second it began, as a message keeps no part of its second.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onlyJoinedSecond(Builder $query): void
    {
        $query->selectRaw("date_trunc('second', inbox_members.created_at)");
    }
}
