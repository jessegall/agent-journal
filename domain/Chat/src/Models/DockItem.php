<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Authorization\WithoutPolicy;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Dto\DockRestriction;
use Domain\Chat\Dto\DockSpace;
use Domain\Chat\Events\DockItemClosed;
use Domain\Chat\Events\DockItemCreated;
use Domain\Chat\Events\DockItemUpdated;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Models\Concerns\Api\DockItemRelationApi;
use Domain\Chat\Resources\DockItemResource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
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
 * @property ClearableOption<string> $closed_at
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> closed()
 * @method static \App\Engine\Domains\ModelQuery<static> closedLastFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> forCardedTypes(list<string> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> forCommands()
 * @method static \App\Engine\Domains\ModelQuery<static> forRecordIn(string $inboxId, \App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> forRecordTypes(list<string> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> forRecordsOf(class-string<\App\Engine\Domains\RootModel> $recordClass)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> inShownOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> lastShownFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> open()
 * @method static \App\Engine\Domains\ModelQuery<static> openIn(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> openInAny(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> openOfAny(list<\App\Engine\Records\RecordReference> $records)
 * @method static \App\Engine\Domains\ModelQuery<static> openOfRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('chat_dock_items')]
#[WithoutPolicy('The model refuses who may not close the card, as a card of the user stays.')]
final class DockItem extends RootModel implements Prunable
{
    use DockItemRelationApi;

    /**
     * The key of the setting that holds how many closed cards of commands are kept.
     */
    public const string KEPT = 'chat.closed_command_cards_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 1000;

    /**
     * The number of cards the dock fits before it makes space for another.
     */
    public const int OPEN_CARD_LIMIT = 6;

    /**
     * {@inheritDoc}
     */
    protected $dateFormat = 'Y-m-d H:i:s.u';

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
     * @param  InboxContract  $inbox
     * @param  DockSpace  $space  the space the open cards of the inbox leave
     * @param  DockRestriction  $dockRestriction  the chats the record may be docked in
     * @param  CreateDockItemData  $data
     * @return self
     */
    public static function create(
        InboxContract $inbox,
        DockSpace $space,
        DockRestriction $dockRestriction,
        CreateDockItemData $data,
    ): self {
        self::assertDockableIn($inbox->id, $dockRestriction);

        $item = new self();

        $item->setInbox($inbox);

        $item->fillFromData($data);
        $item->fillFromData($data->state);

        $item->showIn($space);

        return $item;
    }

    // ----------[ Mutations ]----------

    /**
     * Closes the card together with others, such as every card of a record that ended; a close that names versions leaves a
     * card that is pinned or changed since.
     */
    public function closeWithOthers(UndockItemsData $data): void
    {
        if ($this->isKeptFrom($data)) {
            return;
        }

        $this->closeNow();
    }

    /**
     * Brings an open card to the front, or opens a closed card when there is room for it.
     *
     * @param  InboxContract  $inbox
     * @param  DockSpace  $space  the space the open cards of the inbox leave
     * @param  DockRestriction  $dockRestriction  the chats the record may be docked in
     * @param  CreateDockItemData  $data
     */
    public function showAgain(
        InboxContract $inbox,
        DockSpace $space,
        DockRestriction $dockRestriction,
        CreateDockItemData $data,
    ): void {
        self::assertDockableIn($inbox->id, $dockRestriction);

        $this->version++;

        $this->fillFromData($data->state);

        if ($this->closed_at->isDefined()) {
            $this->closed_at->clear();

            $this->showIn($space);

            return;
        }

        $this->show($space);
    }

    /**
     * Pins or unpins the card, unless it changed since the version the page showed.
     */
    public function updateWith(InboxContract $inbox, UpdateDockItemData $data): void
    {
        $this->assertIn($inbox);

        if ($this->isChangedFrom($data->version)) {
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
        InboxContract $inbox,
        UndockItemData $data,
        Actor $closer,
    ): void {
        $this->assertIn($inbox);

        if ($this->isChangedFrom($data->version)) {
            return;
        }

        $this->assertClosableBy($closer);

        $this->closeNow();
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
     * Whether an offered record may be docked quietly: never when it was docked in the inbox before or belongs to
     * another chat.
     */
    public static function mayBeOfferedIn(
        string $inboxId,
        RecordReference $record,
        DockRestriction $dockRestriction,
    ): bool {
        $isDocked = self::query()->forRecordIn($inboxId, $record)->exists();

        return ! $isDocked && $dockRestriction->allows($inboxId);
    }

    // ----------[ Getters ]----------

    /**
     * The closed cards of commands, the one closed last first. The closed card of any other record is kept: it lists
     * the record in its chat and keeps it from being docked there again.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::query()->closed()->forCommands()->closedLastFirst();
    }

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
    private function assertIn(InboxContract $inbox): void
    {
        $isWrongInbox = $this->inbox_id !== $inbox->id;

        if ($isWrongInbox) {
            throw DockItemRefused::wrongChat();
        }
    }

    /**
     * Fails when an agent closes a pinned card or one that waits for the user.
     */
    private function assertClosableBy(Actor $closer): void
    {
        if (new UserActorType()->includes($closer)) {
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
     * Shows the card from now on, in place of the card that leaves a full dock; refused when none may leave.
     */
    private function showIn(DockSpace $space): void
    {
        $space->assertAvailable();

        foreach ($space->leavingItem() as $oldest) {
            $oldest->closeNow();
        }

        $this->show($space);
    }

    /**
     * Displays the card after the cards that are already open and refreshes the dock.
     */
    private function show(DockSpace $space): void
    {
        $this->shown_at = $space->nextShownAt();

        $this->save();

        $this->raise(new DockItemCreated($this->inbox_id, $this->id, $this->is_waiting));
    }

    /**
     * Whether the card changed since the version; never when none is given.
     */
    private function isChangedFrom(int|Optional $version): bool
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
     * Closes the card now.
     */
    private function closeNow(): void
    {
        $this->closed_at = now();
        $this->version++;

        $this->save();

        $this->raise(new DockItemClosed($this->inbox_id, $this->id, $this->is_waiting));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the cards to those that were closed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function closed(Builder $query): void
    {
        $query->whereNotNull('closed_at');
    }

    /**
     * Limits the cards to those of commands.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forCommands(Builder $query): void
    {
        $query->forRecordsOf(Process::class);
    }

    /**
     * Limits the cards to those of records of one class.
     *
     * @param  Builder<self>  $query
     * @param  class-string<RootModel>  $recordClass
     */
    #[Scope]
    protected function forRecordsOf(Builder $query, string $recordClass): void
    {
        $query->whereLike('record', RecordReference::to($recordClass, '%')->toText());
    }

    /**
     * Limits the cards to those of records of the types; none for no type.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $types
     */
    #[Scope]
    protected function forRecordTypes(Builder $query, array $types): void
    {
        $query->where(static function (Builder $any) use ($types): void {
            $any->whereRaw('false');

            foreach ($types as $type) {
                $any->orWhereLike('record', addcslashes($type, '\\%_').':%');
            }
        });
    }

    /**
     * Orders the cards by when they were closed, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function closedLastFirst(Builder $query): void
    {
        $query->orderByDesc('closed_at')->orderByDesc('id');
    }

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
        $query->inInbox($inboxId)->where('record', $record->toText());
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
     * Puts the item shown last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastShownFirst(Builder $query): void
    {
        $query->orderByDesc('shown_at')->orderByDesc('id');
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
     * The open cards of any of the records, in every inbox.
     *
     * @param  Builder<self>  $query
     * @param  list<RecordReference>  $records
     */
    #[Scope]
    protected function openOfAny(Builder $query, array $records): void
    {
        $references = array_map(static fn (RecordReference $record): string => $record->toText(), $records);

        $query->open()->whereIn('record', $references);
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
     * The cards ever docked in one inbox, closed ones too.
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
     * The open cards of one inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function openIn(Builder $query, string $inboxId): void
    {
        $query->open()->inInbox($inboxId);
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
        $query->open()->whereIn('inbox_id', $inboxIds);
    }
}
