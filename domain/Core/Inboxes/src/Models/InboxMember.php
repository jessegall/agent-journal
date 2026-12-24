<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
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
 * @property-read Inbox $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> joinedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notReadersFor(\App\Engine\Actors\Contracts\Actor $viewer)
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
     * @param  string  $inboxId
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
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
     * Keeps, in a query about messages, the members who have not read the message, apart from its writer and the viewer.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $viewer
     */
    #[Scope]
    protected function notReadersFor(Builder $query, Actor $viewer): void
    {
        $readings = $query->getQuery()->newQuery()->from('message_readers')
            ->whereColumn('message_readers.message_id', 'messages.id')
            ->whereColumn('message_readers.actor_id', 'inbox_members.actor_id');

        $query->whereColumn('inbox_members.actor_id', '!=', 'messages.actor_id')
            ->whereNot('inbox_members.actor_id', $viewer->actorId())
            ->whereNotExists($readings);
    }
}
