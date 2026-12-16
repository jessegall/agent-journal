<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Dto\ChatMembership;
use Domain\Chat\Dto\DockRestriction;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Events\DockItemClosed;
use Domain\Chat\Events\DockItemCreated;
use Domain\Chat\Events\DockItemUpdated;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Resources\DockItemResource;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A record docked above a chat's message box, as a card: a root of the Chat domain beside the chat marks.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $record
 * @property bool $is_pinned
 * @property bool $is_waiting
 * @property Carbon $shown_at
 * @property Option<string> $closed_at
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> inShownOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofCardedTypes(list<string> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> ofRecordIn(string $inboxId, \App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> openIn(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> openInAny(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> openOfRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unpinned()
 *
 * @mixin \Eloquent
 */
#[Table('chat_dock_items')]
final class DockItem extends RootModel
{
    /**
     * The most cards a chat shows at once.
     */
    public const int MAX_OPEN = 6;

    /**
     * {@inheritDoc}
     */
    protected $attributes = [
        'is_pinned' => false,
        'is_waiting' => false,
        'version' => 1,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_waiting' => 'boolean',
            'shown_at' => 'datetime',
            'closed_at' => OptionCast::class,
            'version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Docks the record in the inbox for a member of it; anyone else is refused.
     *
     * @param  Inbox  $inbox
     * @param  ChatMembership  $membership
     * @param  array<int, DockItem>  $openItems
     * @param  DockRestriction  $dockRestriction
     * @param  CreateDockItemData  $data
     * @return self
     */
    public static function createForMember(
        Inbox $inbox,
        ChatMembership $membership,
        array $openItems,
        DockRestriction $dockRestriction,
        CreateDockItemData $data,
    ): self {
        self::assertMember($membership);

        return self::create($inbox, $openItems, $dockRestriction, $data);
    }

    /**
     * Docks the record in the inbox, making room among its open cards when six are there.
     *
     * @param  Inbox  $inbox
     * @param  array<int, self>  $openItems  the inbox's open cards
     * @param  DockRestriction  $dockRestriction  the chats the record may be docked in
     * @param  CreateDockItemData  $data
     * @return self
     */
    public static function create(
        Inbox $inbox,
        array $openItems,
        DockRestriction $dockRestriction,
        CreateDockItemData $data,
    ): self {
        self::assertDockableIn($inbox->id, $dockRestriction);

        self::closeOldestWhenFull($openItems);

        $item = new self();

        $item->fillFromData($data);

        $item->inbox_id = $inbox->id;
        $item->shown_at = now();

        $item->save();

        $item->raise(new DockItemCreated($item->inbox_id, $item->id));

        return $item;
    }

    // ----------[ Mutations ]----------

    /**
     * Closes the card because of what happened to its record; a close that comes later leaves a card that was pinned or
     * changed since the close was requested.
     */
    public function closeForRecord(UndockItemsData $data): void
    {
        if ($this->isKeptFrom($data)) {
            return;
        }

        $this->closed_at = new Some(now()->toIso8601String());
        $this->version++;

        $this->save();

        $this->raise(new DockItemClosed($this->inbox_id, $this->id));
    }

    /**
     * Shows a closed card again, making room among the inbox's open cards, while its record may still be docked in the
     * inbox; a card that shows stays where it is.
     *
     * @param  Inbox  $inbox
     * @param  ChatMembership  $membership
     * @param  array<int, self>  $openItems  the inbox's open cards
     * @param  DockRestriction  $dockRestriction  the chats the record may be docked in
     * @param  CreateDockItemData  $data
     */
    public function showAgain(
        Inbox $inbox,
        ChatMembership $membership,
        array $openItems,
        DockRestriction $dockRestriction,
        CreateDockItemData $data,
    ): void {
        self::assertMember($membership);

        self::assertDockableIn($inbox->id, $dockRestriction);

        if ($this->closed_at->isEmpty()) {
            return;
        }

        self::closeOldestWhenFull($openItems);

        $this->is_waiting = $data->isWaiting;
        $this->closed_at = None::create();
        $this->shown_at = now();
        $this->version++;

        $this->save();

        $this->raise(new DockItemCreated($this->inbox_id, $this->id));
    }

    /**
     * Pins or unpins the card, unless it changed since the version the page showed.
     */
    public function updateWith(Inbox $inbox, ChatMembership $membership, UpdateDockItemData $data): void
    {
        self::assertMember($membership);
        $this->assertIn($inbox);

        $isStale = $this->version !== $data->version;

        if ($isStale) {
            return;
        }

        $this->is_pinned = $data->isPinned;
        $this->version++;

        $this->save();

        $this->raise(new DockItemUpdated($this->inbox_id, $this->id));
    }

    /**
     * Closes the card, unless it changed since the version the page showed; an agent may not close a pinned or waiting card.
     */
    public function close(Inbox $inbox, ChatMembership $membership, DockItemCloser $closer, int $shownVersion): void
    {
        self::assertMember($membership);
        $this->assertIn($inbox);

        $isStale = $this->version !== $shownVersion;

        if ($isStale) {
            return;
        }

        $this->assertClosableBy($closer);

        $this->closed_at = new Some(now()->toIso8601String());
        $this->version++;

        $this->save();

        $this->raise(new DockItemClosed($this->inbox_id, $this->id));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DockItemResource
    {
        return DockItemResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The chat the record is docked in.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * Whether a later close leaves the card: it is pinned, or it changed since the version the close was requested at.
     */
    private function isKeptFrom(UndockItemsData $data): bool
    {
        $isLateClose = $data->versions !== [];
        $isChangedSince = ($data->versions[$this->id] ?? null) !== $this->version;

        return $isLateClose && ($this->is_pinned || $isChangedSince);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses someone outside the chat.
     */
    private static function assertMember(ChatMembership $membership): void
    {
        if (! $membership->isMember) {
            throw DockItemRefused::notMember();
        }
    }

    /**
     * Fails for a record that may not be docked in this chat.
     */
    private static function assertDockableIn(string $inboxId, DockRestriction $dockRestriction): void
    {
        if (! $dockRestriction->allows($inboxId)) {
            throw DockItemRefused::wrongChat();
        }
    }

    /**
     * Fails for a card of another chat.
     */
    private function assertIn(Inbox $inbox): void
    {
        $isWrongInbox = $this->inbox_id !== $inbox->id;

        if ($isWrongInbox) {
            throw DockItemRefused::wrongChat();
        }
    }

    /**
     * Fails when an agent closes a pinned card or one that waits for the user.
     */
    private function assertClosableBy(DockItemCloser $closer): void
    {
        if ($closer->isNot(DockItemCloser::Agent)) {
            return;
        }

        if ($this->is_pinned) {
            throw DockItemRefused::pinned();
        }

        if ($this->is_waiting) {
            throw DockItemRefused::waiting();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Closes the oldest open card that is neither pinned nor waiting when six are open; fails when none may go.
     *
     * @param  array<int, self>  $openItems
     */
    private static function closeOldestWhenFull(array $openItems): void
    {
        $hasSpace = count($openItems) < self::MAX_OPEN;

        if ($hasSpace) {
            return;
        }

        $leaving = array_filter($openItems, self::isLeavable(...));

        usort($leaving, self::compareShownTimes(...));

        $oldest = Option::fromValue($leaving[0] ?? null)->getOrThrow(DockItemRefused::chatFull());

        $oldest->closed_at = new Some(now()->toIso8601String());
        $oldest->version++;

        $oldest->save();

        $oldest->raise(new DockItemClosed($oldest->inbox_id, $oldest->id));
    }

    /**
     * Whether the card may leave to make room: it is neither pinned nor waiting.
     */
    private static function isLeavable(self $item): bool
    {
        return ! $item->is_pinned && ! $item->is_waiting;
    }

    /**
     * The order of two cards by when they were shown, the earliest first.
     */
    private static function compareShownTimes(self $first, self $second): int
    {
        return $first->shown_at <=> $second->shown_at;
    }

    // ----------[ Queries ]----------

    /**
     * Whether an offered record is docked quietly: never when it was docked in the inbox before, belongs to another chat
     * or would push out a pinned or waiting card.
     *
     * @param  string  $inboxId
     * @param  Option<self>  $existing  the record's card in the inbox, open or closed
     * @param  array<int, self>  $openItems  the inbox's open cards
     * @param  DockRestriction  $dockRestriction  the chats the record may be docked in
     * @return bool
     */
    public static function isOfferedIn(
        string $inboxId,
        Option $existing,
        array $openItems,
        DockRestriction $dockRestriction,
    ): bool {
        return $existing->isEmpty() && $dockRestriction->allows($inboxId) && self::hasSpaceAmong($openItems);
    }

    /**
     * Whether one more card fits among the open ones: fewer than six, or one that may leave.
     *
     * @param  array<int, self>  $openItems
     * @return bool
     */
    public static function hasSpaceAmong(array $openItems): bool
    {
        $isFull = count($openItems) >= self::MAX_OPEN;

        return ! $isFull || array_filter($openItems, self::isLeavable(...)) !== [];
    }

    // ----------[ Scopes ]----------

    /**
     * The card of a record in one inbox, open or closed.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function ofRecordIn(Builder $query, string $inboxId, RecordReference $record): void
    {
        $query->where('inbox_id', $inboxId)->where('record', $record->toText());
    }

    /**
     * The cards in the order they were shown, the newest last.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inShownOrder(Builder $query): void
    {
        $query->orderBy('shown_at')->orderBy('id');
    }

    /**
     * The cards that are not pinned.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unpinned(Builder $query): void
    {
        $query->where('is_pinned', false);
    }

    /**
     * The open cards of a record, in every inbox.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function openOfRecord(Builder $query, RecordReference $record): void
    {
        $query->where('record', $record->toText())->whereNull('closed_at');
    }

    /**
     * The cards of records whose type has a card now; those of a domain that is off are left out.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $types
     */
    #[Scope]
    protected function ofCardedTypes(Builder $query, array $types): void
    {
        $query->where(static function (Builder $carded) use ($types): void {
            foreach ($types as $type) {
                $carded->orWhereLike('record', "{$type}:%");
            }
        });
    }

    /**
     * The open cards of any of the inboxes.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $inboxIds
     */
    #[Scope]
    protected function openInAny(Builder $query, array $inboxIds): void
    {
        $query->whereIn('inbox_id', $inboxIds)->whereNull('closed_at');
    }

    /**
     * The open cards of one inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function openIn(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId)->whereNull('closed_at');
    }
}
