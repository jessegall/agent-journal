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
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string|list<string> $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> joinedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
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
     * Hides the inbox from the member's open inboxes; nothing for one that is hidden already.
     */
    public function hide(): void
    {
        if ($this->is_hidden) {
            return;
        }

        $this->is_hidden = true;

        $this->save();

        $this->raise(new InboxMemberHidden($this->inbox_id, $this->actor_id));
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
