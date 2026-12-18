<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\Events\InboxMemberMoved;
use Domain\Core\Inboxes\Events\InboxMemberOpened;
use Domain\Core\Inboxes\Events\InboxMemberUpdated;
use Domain\Core\Inboxes\Models\Concerns\Api\InboxMemberRelationApi;
use Domain\Core\Inboxes\Resources\InboxMemberResource;
use Illuminate\Database\Eloquent\Attributes\Table;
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
 * @property float $tab_position
 * @property-read Inbox $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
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
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_hidden' => false,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_hidden' => 'boolean',
            'opened_at' => 'datetime',
            'tab_position' => 'float',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its inbox.
     */
    public static function create(Inbox $inbox, Actor $actor): self
    {
        $member = new self();

        $member->setActor($actor);

        $member->setInbox($inbox);

        $member->opened_at = now();
        $member->tab_position = (float) now()->format('U.u');

        $member->save();

        return $member;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the membership: whether the member hides the inbox from its open chats.
     */
    public function updateWith(UpdateInboxMemberData $data): void
    {
        $this->fillFromData($data);
        $this->save();
        $this->raise(new InboxMemberUpdated($this->inbox_id, $this->actor_id));
    }

    /**
     * Records that the member opened the inbox now, and shows it among the member's open chats again.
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
}
