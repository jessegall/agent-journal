<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Events\InboxMemberFavoriteAdded;
use Domain\Core\Inboxes\Events\InboxMemberFavoriteRemoved;
use Domain\Core\Inboxes\Events\InboxMemberHidden;
use Domain\Core\Inboxes\Events\InboxMemberMoved;
use Domain\Core\Inboxes\Events\InboxMemberOpened;
use Domain\Core\Inboxes\Events\InboxMemberPinned;
use Domain\Core\Inboxes\Events\InboxMemberUnpinned;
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
 * @property InboxAccess $access
 * @property bool $is_hidden
 * @property Carbon $opened_at
 * @property float $tab_position
 * @property bool $is_pinned
 * @property bool $is_favorite
 * @property-read Inbox $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> favorite()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notReadersFor(\App\Engine\Actors\Contracts\Actor $viewer)
 * @method static \App\Engine\Domains\ModelQuery<static> pinned()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('inbox_members')]
final class InboxMember extends ChildModel
{
    use BelongsToOneActor;
    use InboxMemberRelationApi;

    /**
     * The updated at.
     */
    public const string|null UPDATED_AT = null;

    /**
     * Preserves the instant this membership began when several members join in one second.
     */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'access' => InboxAccess::Full->value,
        'is_hidden' => false,
        'is_pinned' => false,
        'is_favorite' => false,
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
            'is_pinned' => 'boolean',
            'is_favorite' => 'boolean',
            'opened_at' => 'datetime',
            'tab_position' => 'float',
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
        $member->tab_position = (float) now()->format('U.u');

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

    /**
     * Puts the member's tab between the tabs of the two members: after the first, before the second.
     *
     * @param  Option<self>  $after
     * @param  Option<self>  $before
     */
    public function moveBetween(Option $after = new None(), Option $before = new None()): void
    {
        $positionAfter = $after->map(static fn (self $member): float => $member->tab_position);
        $positionBefore = $before->map(static fn (self $member): float => $member->tab_position);

        $this->tab_position = match (true) {
            $positionAfter->isDefined() && $positionBefore->isDefined() => ($positionAfter->get() + $positionBefore->get()) / 2,
            $positionAfter->isDefined() => $positionAfter->get() + 1,
            $positionBefore->isDefined() => $positionBefore->get() - 1,
            default => $this->tab_position,
        };

        $this->save();

        $this->raise(new InboxMemberMoved($this->inbox_id, $this->actor_id));
    }

    /**
     * Pins the member's tab of the inbox; nothing for one that is pinned already.
     */
    public function pin(): void
    {
        if ($this->is_pinned) {
            return;
        }

        $this->is_pinned = true;

        $this->save();

        $this->raise(new InboxMemberPinned($this->inbox_id, $this->actor_id));
    }

    /**
     * Takes the member's tab of the inbox off its pinned tabs; nothing for one that is not pinned.
     */
    public function unpin(): void
    {
        if (! $this->is_pinned) {
            return;
        }

        $this->is_pinned = false;

        $this->save();

        $this->raise(new InboxMemberUnpinned($this->inbox_id, $this->actor_id));
    }

    /**
     * Makes the inbox one of the member's favorites; nothing for one that is a favorite already.
     */
    public function addFavorite(): void
    {
        if ($this->is_favorite) {
            return;
        }

        $this->is_favorite = true;

        $this->save();

        $this->raise(new InboxMemberFavoriteAdded($this->inbox_id, $this->actor_id));
    }

    /**
     * Takes the inbox off the member's favorites; nothing for one that is no favorite.
     */
    public function removeFavorite(): void
    {
        if (! $this->is_favorite) {
            return;
        }

        $this->is_favorite = false;

        $this->save();

        $this->raise(new InboxMemberFavoriteRemoved($this->inbox_id, $this->actor_id));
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
     * Keeps the members whose tab of the inbox is pinned.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pinned(Builder $query): void
    {
        $query->where('is_pinned', true);
    }

    /**
     * Keeps the members who made the inbox one of their favorites.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function favorite(Builder $query): void
    {
        $query->where('is_favorite', true);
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
