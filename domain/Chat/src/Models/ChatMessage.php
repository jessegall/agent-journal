<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Models\Message;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\Contracts\AuthoredModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Events\ChatMessageChanged;
use Domain\Chat\Resources\ChatMessageResource;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $inbox_id
 * @property string $source_type
 * @property string $source_id
 * @property ChatMessageType $type
 * @property int $group_number
 * @property string $author_type
 * @property string $author_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ActorReference $author
 * @property-read Chat $chat
 * @property-read Inbox $inbox
 * @property-read RecordMetadata $record_metadata
 * @property-read Model $source
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ChatMessage extends JournalModel
{
    use Linkable;

    public const int PAGE_SIZE = 50;

    /**
     * The most seconds after one author's last message that their next message still joins its group.
     */
    private const int GROUP_SECONDS_LIMIT = 30;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ChatMessageType::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new entry for the source in the inbox's chat, in its author's open group after the inbox's latest entry or the
     * next one, saved and announced; the caller records a source only once.
     *
     * @param  Option<self>  $latest
     */
    public static function create(
        string $inboxId,
        RecordIdentity $source,
        ChatMessageType $type,
        ActorReference $author,
        CarbonImmutable $at,
        Option $latest,
    ): self {
        $entry = new self();
        $entry->setSource($inboxId, $source, $type);
        $entry->setGroup($latest, $author, $at);
        $entry->saveAndAssert();

        $entry->raise(new ChatMessageChanged($inboxId, $entry->id));

        return $entry;
    }

    // ----------[ Mutations ]----------

    /**
     * The source changed what it shows, such as a question that was answered; the entry keeps its place.
     */
    public function reload(): void
    {
        $this->touch();

        $this->raise(new ChatMessageChanged($this->inbox_id, $this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the entry is an ordinary message, not a reaction, a question or an event.
     */
    public function isOrdinaryMessage(): bool
    {
        return $this->type === ChatMessageType::Message;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ChatMessageResource
    {
        return ChatMessageResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The actor who made the entry's source.
     *
     * @return Attribute<ActorReference, never>
     */
    protected function author(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->author_type, $this->author_id));
    }

    // ----------[ Relations ]----------

    /**
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Chat, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class, 'inbox_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a replay that names another inbox than the one the entry was recorded in.
     *
     * @throws InboxUnavailable
     */
    public function assertInInbox(string $inboxId): void
    {
        if ($this->belongsToDifferentInbox($inboxId)) {
            throw InboxUnavailable::forId($inboxId);
        }
    }

    // ----------[ Internals ]----------

    private function setSource(string $inboxId, RecordIdentity $source, ChatMessageType $type): void
    {
        $this->inbox_id = $inboxId;
        $this->source_type = $source->type;
        $this->source_id = $source->id;
        $this->type = $type;
    }

    /**
     * Places the entry in its author's open group after the latest entry, or the next group.
     *
     * @param  Option<self>  $latest
     */
    private function setGroup(Option $latest, ActorReference $author, CarbonImmutable $at): void
    {
        $this->group_number = $this->groupAfter($latest, $author, $at);
        $this->author_type = $author->type;
        $this->author_id = $author->id;
    }

    /**
     * The group of the next entry: the latest group while it is the same author's and within the window, else the next.
     *
     * @param  Option<self>  $latestEntry
     */
    private function groupAfter(Option $latestEntry, ActorReference $author, CarbonImmutable $at): int
    {
        if ($latestEntry->isEmpty()) {
            return 1;
        }

        $latest = $latestEntry->get();

        if (self::belongsToPreviousGroup($latest, $author, $at)) {
            return $latest->group_number;
        }

        return $latest->group_number + 1;
    }

    /**
     * Whether the entry was written by the author.
     */
    private function isSameAuthor(ActorReference $author): bool
    {
        return $this->author_type === $author->type && $this->author_id === $author->id;
    }

    /**
     * Whether a later entry at that time still joins this entry's group.
     */
    private function isWithinGroupWindow(CarbonImmutable $at): bool
    {
        return $this->created_at->diffInSeconds($at) <= self::GROUP_SECONDS_LIMIT;
    }

    // ----------[ Scopes ]----------

    /**
     * The inbox's entries, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestInInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId)->latest('created_at')->latest('id');
    }

    /**
     * The entries of the type.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofType(Builder $query, ChatMessageType $type): void
    {
        $query->where('type', $type);
    }

    /**
     * The entry that shows the source.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forSource(Builder $query, AuthoredModel $source): void
    {
        $query->forSourceKey($source->getMorphClass(), (string) $source->getKey());
    }

    /**
     * The entry that shows the source of that alias and key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forSourceKey(Builder $query, string $sourceType, string $sourceId): void
    {
        $query->where('source_type', $sourceType)->where('source_id', $sourceId);
    }

    /**
     * The entry that shows this message.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forMessage(Builder $query, string $messageId): void
    {
        $query->forSourceKey(Message::linkType(), $messageId);
    }

    /**
     * The entry that shows this question.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forQuestion(Builder $query, string $questionId): void
    {
        $query->forSourceKey(QuestionNotificationKey::target(), $questionId);
    }

    /**
     * The inbox's entries before the cursor entry, newest first; the first page without one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pageBefore(Builder $query, string $inboxId, self|null $cursor = null): void
    {
        $query->where('inbox_id', $inboxId)
            ->when($cursor !== null, fn (Builder $older) => $older->olderThanCursor($cursor))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function afterMessage(Builder $query, self $cursor): void
    {
        $query->where('created_at', '>', $cursor->created_at)->orWhere->tiedAfter($cursor);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function tiedAfter(Builder $query, self $cursor): void
    {
        $query->where('created_at', $cursor->created_at)->where('id', '>', $cursor->id);
    }

    /**
     * Entries of these ids, or the entries that show these messages.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $entryIds
     * @param  list<string>  $messageIds
     */
    #[Scope]
    protected function entriesOrMessages(Builder $query, array $entryIds, array $messageIds): void
    {
        $query->where(fn (Builder $wanted) => $wanted->whereIn('id', $entryIds)->orWhere->messagesOf($messageIds));
    }

    /**
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope]
    protected function messagesOf(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->ofType(ChatMessageType::Message)->whereIn('source_id', $flatIds);
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function pageAfter(Builder $query, self $cursor): void
    {
        $query->forInbox($cursor->inbox_id)
            ->where(fn (Builder $after) => $after->afterMessage($cursor))
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * The rows of the given inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * The rows of any of the inboxes.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope]
    protected function forInboxes(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereIn('inbox_id', $flatIds);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function latestActivityPerInbox(Builder $query): void
    {
        $query->groupBy('inbox_id')->select('inbox_id')->selectMax('created_at', 'last_active_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestCreatedFirst(Builder $query): void
    {
        $query->latest('created_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function beforeCursor(Builder $query, ChatMessage|null $cursor = null): void
    {
        $query
            ->where('created_at', '<', $cursor->created_at)
            ->orWhere(fn (Builder $tied) => $tied
                ->where('created_at', $cursor->created_at)
                ->where('id', '<', $cursor->id));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function olderThanCursor(Builder $query, ChatMessage|null $cursor = null): void
    {
        $query->where(fn (Builder $before) => $before->beforeCursor($cursor));
    }

    /**
     * The inbox the record belongs to.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }

    private function belongsToDifferentInbox(string $inboxId): bool
    {
        return $this->inbox_id !== $inboxId;
    }

    private static function belongsToPreviousGroup(
        ChatMessage $latest,
        ActorReference $author,
        CarbonImmutable $at,
    ): bool {
        return $latest->isSameAuthor($author) && $latest->isWithinGroupWindow($at);
    }
}
