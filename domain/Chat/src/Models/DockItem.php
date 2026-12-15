<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\CloseDockItemsData;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\UpdateDockItemData;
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
     * The record types that belong to the one chat holding their mark.
     */
    private const array CHAT_BOUND_TYPES = [
        'question',
        'command',
    ];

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
     * @param  Actor  $actor
     * @param  array<int, DockItem>  $openItems
     * @param  array<int, string>  $markInboxIds
     * @param  CreateDockItemData  $data
     * @return self
     */
    public static function createForMember(
        Inbox $inbox,
        Actor $actor,
        array $openItems,
        array $markInboxIds,
        CreateDockItemData $data,
    ): self {
        $inbox->assertMember($actor);

        return self::create($inbox, $openItems, $markInboxIds, $data);
    }

    /**
     * Docks the record in the inbox, making room among its open cards when six are there.
     *
     * @param  Inbox  $inbox
     * @param  array<int, self>  $openItems  the inbox's open cards
     * @param  array<int, string>  $markInboxIds  the inboxes that hold a mark of the record
     * @param  CreateDockItemData  $data
     * @return self
     */
    public static function create(Inbox $inbox, array $openItems, array $markInboxIds, CreateDockItemData $data): self
    {
        $record = RecordReference::fromText($data->record);

        self::assertBoundTo($record, $inbox->id, $markInboxIds);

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
     * changed since it was asked.
     */
    public function closeForRecord(CloseDockItemsData $data): void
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
     * Shows a closed card again, making room among the inbox's open cards; a card that shows stays where it is.
     *
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  CreateDockItemData  $data
     * @param  array<int, self>  $openItems  the inbox's open cards
     */
    public function showAgain(Inbox $inbox, Actor $actor, CreateDockItemData $data, array $openItems): void
    {
        $inbox->assertMember($actor);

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
    public function updateWith(Inbox $inbox, Actor $actor, UpdateDockItemData $data): void
    {
        $inbox->assertMember($actor);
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
    public function close(Inbox $inbox, Actor $actor, DockItemCloser $closer, int $shownVersion): void
    {
        $inbox->assertMember($actor);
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
     * Whether a later close leaves the card: it is pinned, or it changed since the version the close was asked at.
     */
    private function isKeptFrom(CloseDockItemsData $data): bool
    {
        $isLateClose = $data->versions !== [];
        $isChangedSince = ($data->versions[$this->id] ?? null) !== $this->version;

        return $isLateClose && ($this->is_pinned || $isChangedSince);
    }

    // ----------[ Asserts ]----------

    /**
     * Fails for a record that belongs to the chats holding its mark, when this chat is not one of them.
     *
     * @param  RecordReference  $record
     * @param  string  $inboxId
     * @param  array<int, string>  $markInboxIds
     */
    private static function assertBoundTo(RecordReference $record, string $inboxId, array $markInboxIds): void
    {
        if (! self::isDockableIn($record, $inboxId, $markInboxIds)) {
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
     * @param  RecordReference  $record
     * @param  Option<self>  $existing  the record's card in the inbox, open or closed
     * @param  array<int, self>  $openItems  the inbox's open cards
     * @param  array<int, string>  $markInboxIds  the inboxes that hold a mark of the record
     * @return bool
     */
    public static function isOfferedIn(
        string $inboxId,
        RecordReference $record,
        Option $existing,
        array $openItems,
        array $markInboxIds,
    ): bool {
        return $existing->isEmpty() && self::isDockableIn(
            $record,
            $inboxId,
            $markInboxIds,
        ) && self::hasSpaceAmong($openItems);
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

    /**
     * Whether the record may be docked in the inbox: a question or a command only in a chat that holds its mark.
     *
     * @param  RecordReference  $record
     * @param  string  $inboxId
     * @param  array<int, string>  $markInboxIds  the inboxes that hold a mark of the record
     * @return bool
     */
    public static function isDockableIn(RecordReference $record, string $inboxId, array $markInboxIds): bool
    {
        $isBound = in_array($record->type, self::CHAT_BOUND_TYPES, true);

        return ! $isBound || in_array($inboxId, $markInboxIds, true);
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
