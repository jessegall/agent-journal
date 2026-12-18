<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Dto\CardedRecordTypes;
use Domain\Chat\Dto\DockRestriction;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Events\DockItemClosed;
use Domain\Chat\Events\DockItemCreated;
use Domain\Chat\Events\DockItemUpdated;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Models\Concerns\Api\DockItemRelationApi;
use Domain\Chat\Resources\DockItemResource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Optional;

/**
 * A record docked above a chat's message box, as a card: a root of the Chat domain beside the chat marks.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $record
 * @property bool $is_pinned
 * @property bool $is_waiting
 * @property Carbon $shown_at
 * @property-read ClearableOption<string> $closed_at
 * @property-write string|Option<string>|\DateTimeInterface $closed_at
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forCardedTypes(list<string> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> forRecordIn(string $inboxId, \App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> inShownOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> open()
 * @method static \App\Engine\Domains\ModelQuery<static> openIn(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> openOfRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unpinned()
 *
 * @mixin \Eloquent
 */
#[Table('chat_dock_items')]
final class DockItem extends RootModel
{
    use DockItemRelationApi;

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
            'closed_at' => ClearableOption::class,
            'version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Docks the record in the inbox, making room among its open cards when six are there.
     *
     * @param  InboxResource  $inbox
     * @param  CardedRecordTypes  $cardedTypes  the record types whose cards count among the inbox's open cards
     * @param  DockRestriction  $dockRestriction  the chats the record may be docked in
     * @param  CreateDockItemData  $data
     * @return self
     */
    public static function create(
        InboxResource $inbox,
        CardedRecordTypes $cardedTypes,
        DockRestriction $dockRestriction,
        CreateDockItemData $data,
    ): self {
        self::assertDockableIn($inbox->id, $dockRestriction);

        $openItems = self::query()->openIn($inbox->id)->forCardedTypes($cardedTypes->types)->get()->all();

        self::closeOldestWhenFull($openItems);

        $item = new self();

        $item->setInbox($inbox);

        $item->fillFromData($data);
        $item->fillFromData($data->state);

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

        $this->closed_at = now();
        $this->version++;

        $this->save();

        $this->raise(new DockItemClosed($this->inbox_id, $this->id));
    }

    /**
     * Shows a closed card again, making room among the inbox's open cards, while its record may still be docked in the
     * inbox; a card that shows stays where it is.
     *
     * @param  InboxResource  $inbox
     * @param  CardedRecordTypes  $cardedTypes  the record types whose cards count among the inbox's open cards
     * @param  DockRestriction  $dockRestriction  the chats the record may be docked in
     * @param  CreateDockItemData  $data
     */
    public function showAgain(
        InboxResource $inbox,
        CardedRecordTypes $cardedTypes,
        DockRestriction $dockRestriction,
        CreateDockItemData $data,
    ): void {
        self::assertDockableIn($inbox->id, $dockRestriction);

        if ($this->closed_at->isEmpty()) {
            return;
        }

        $openItems = self::query()->openIn($inbox->id)->forCardedTypes($cardedTypes->types)->get()->all();

        self::closeOldestWhenFull($openItems);

        $this->fillFromData($data->state);

        $this->closed_at->clear();

        $this->shown_at = now();
        $this->version++;

        $this->save();

        $this->raise(new DockItemCreated($this->inbox_id, $this->id));
    }

    /**
     * Pins or unpins the card, unless it changed since the version the page showed.
     */
    public function updateWith(InboxResource $inbox, UpdateDockItemData $data): void
    {
        $this->assertIn($inbox);

        if ($this->changedSince($data->version)) {
            return;
        }

        $this->fillFromData($data->state);

        $this->version++;

        $this->save();

        $this->raise(new DockItemUpdated($this->inbox_id, $this->id));
    }

    /**
     * Closes the card, unless it changed since the version the page showed; an agent may not close a pinned or waiting card.
     */
    public function close(
        InboxResource $inbox,
        UndockItemData $data,
    ): void {
        $this->assertIn($inbox);

        if ($this->changedSince($data->version)) {
            return;
        }

        $this->assertClosableBy($data->closer);

        $this->closed_at = now();
        $this->version++;

        $this->save();

        $this->raise(new DockItemClosed($this->inbox_id, $this->id));
    }

    // ----------[ Relations ]----------

    /**
     * The inbox of the dock item.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether an offered record is docked quietly: never when it was docked in the inbox before, belongs to another chat
     * or would push out a pinned or waiting card.
     *
     * @param  string  $inboxId
     * @param  RecordReference  $record
     * @param  CardedRecordTypes  $cardedTypes  the record types whose cards count among the inbox's open cards
     * @param  DockRestriction  $dockRestriction  the chats the record may be docked in
     * @return bool
     */
    public static function isOfferedIn(
        string $inboxId,
        RecordReference $record,
        CardedRecordTypes $cardedTypes,
        DockRestriction $dockRestriction,
    ): bool {
        $isDocked = self::query()->forRecordIn($inboxId, $record)->exists();
        $openItems = self::query()->openIn($inboxId)->forCardedTypes($cardedTypes->types)->get()->all();

        return ! $isDocked && $dockRestriction->allows($inboxId) && self::hasSpaceAmong($openItems);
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

    // ----------[ Asserts ]----------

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
    private function assertIn(InboxResource $inbox): void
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
     * Whether the card changed since the version; never when none is given.
     */
    private function changedSince(int|Optional $version): bool
    {
        return is_int($version) && $this->version !== $version;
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

        $oldest->closed_at = now();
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

    /**
     * Whether one more card fits among the open ones: fewer than six, or one that may leave.
     *
     * @param  array<int, self>  $openItems
     * @return bool
     */
    private static function hasSpaceAmong(array $openItems): bool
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
    protected function forRecordIn(Builder $query, string $inboxId, RecordReference $record): void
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
        $query->open()->where('record', $record->toText());
    }

    /**
     * The cards of records whose type has a card now; those of a domain that is off are left out.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $types
     */
    #[Scope]
    protected function forCardedTypes(Builder $query, array $types): void
    {
        $query->where(static function (Builder $carded) use ($types): void {
            foreach ($types as $type) {
                $carded->orWhereLike('record', "{$type}:%");
            }
        });
    }

    /**
     * Keeps the items that are open, in any chat.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('closed_at');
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
        $query->open()->where('inbox_id', $inboxId);
    }
}
