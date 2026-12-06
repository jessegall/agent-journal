<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Mcp\Concerns\Linkable;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Models\Message;
use App\Records\Contracts\AuthoredModel;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Events\ChatMessageChanged;
use Domain\Chat\Resources\ChatMessageResource;
use Domain\Questions\Dtos\QuestionNotificationKeys;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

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
 * @property-read mixed $author
 * @property-read Model $source
 *
 * @mixin \Eloquent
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
     * Records the source in the inbox's chat once; a replay finds the entry it made, and a replay that names another
     * inbox is refused. The entry joins its author's open group, or opens the next one.
     *
     * @throws InboxUnavailable
     */
    public static function create(
        string $inboxId,
        AuthoredModel $source,
        ChatMessageType $type,
        CarbonImmutable $at,
    ): self {
        $existing = self::findForSource($source);

        if ($existing !== null) {
            $existing->assertInInbox($inboxId);

            return $existing;
        }

        return self::recordNew($inboxId, $source, $type, $at);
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

    // ----------[ Transformers ]----------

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

    // ----------[ Asserts ]----------

    /**
     * Refuses a replay that names another inbox than the one the entry was recorded in.
     *
     * @throws InboxUnavailable
     */
    private function assertInInbox(string $inboxId): void
    {
        if ($this->inbox_id !== $inboxId) {
            throw InboxUnavailable::forId($inboxId);
        }
    }

    // ----------[ Internals ]----------

    /**
     * A new entry for the source, in its author's open group or the next one, saved and announced.
     */
    private static function recordNew(
        string $inboxId,
        AuthoredModel $source,
        ChatMessageType $type,
        CarbonImmutable $at,
    ): self {
        $author = $source->author();
        $latest = self::findLockedNewestInInbox($inboxId);

        $entry = new self();
        $entry->inbox_id = $inboxId;
        $entry->source_type = $source->getMorphClass();
        $entry->source_id = $source->getKey();
        $entry->type = $type;
        $entry->group_number = self::groupAfter($latest, $author, $at);
        $entry->author_type = $author->type;
        $entry->author_id = $author->id;

        $entry->saveAndAssert();

        $entry->raise(new ChatMessageChanged($inboxId, $entry->id));

        return $entry;
    }

    /**
     * The group of the next entry: the latest group while it is the same author's and within the window, else the next.
     */
    private static function groupAfter(self|null $latest, ActorReference $author, CarbonImmutable $at): int
    {
        if ($latest === null) {
            return 1;
        }

        if ($latest->isSameAuthor($author) && $latest->isWithinGroupWindow($at)) {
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

    // ----------[ Queries ]----------

    /**
     * Whether the entry is an ordinary message, not a reaction, a question or an event.
     */
    public function isOrdinaryMessage(): bool
    {
        return $this->type === ChatMessageType::Message;
    }

    /**
     * The entry that shows the source, or none while it is not recorded yet.
     */
    public static function findForSource(AuthoredModel $source): self|null
    {
        return self::query()->forSource($source)->first();
    }

    /**
     * The entry that shows the record of this type and id, or none while it is not recorded yet.
     */
    public static function findForSourceKey(string $sourceType, string $sourceId): self|null
    {
        return self::query()->forSourceKey($sourceType, $sourceId)->first();
    }

    /**
     * The entry that shows the message, or none while it is not recorded yet.
     */
    public static function findForMessage(string $messageId): self|null
    {
        return self::query()->forSourceKey(Message::linkType(), $messageId)->first();
    }

    /**
     * The card that shows the question, or none while it is not recorded yet.
     */
    public static function findForQuestion(string $questionId): self|null
    {
        return self::query()->forSourceKey(QuestionNotificationKeys::target(), $questionId)->first();
    }

    /**
     * The event that shows the record, or none while it is not recorded yet.
     */
    public static function findForEvent(AuthoredModel $record): self|null
    {
        return self::query()->forSource($record)->ofType(ChatMessageType::Event)->first();
    }

    /**
     * The inbox's newest entry, locked so the next entry's group is worked out from it alone; none in an empty inbox.
     */
    public static function findLockedNewestInInbox(string $inboxId): self|null
    {
        return self::locked()->newestInInbox($inboxId)->first();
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
     * The inbox's entries before the cursor entry, newest first; the first page without one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pageBefore(Builder $query, string $inboxId, self|null $cursor): void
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
    protected function createdAfter(Builder $query, self $cursor): void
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
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function messagesOf(Builder $query, array $ids): void
    {
        $query->ofType(ChatMessageType::Message)->whereIn('source_id', $ids);
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function pageAfter(Builder $query, self $cursor): void
    {
        $query->ofInbox($cursor->inbox_id)
            ->where(fn (Builder $after) => $after->createdAfter($cursor))
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * The rows of the given inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * The rows of any of the inboxes.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofInboxes(Builder $query, array $ids): void
    {
        $query->whereIn('inbox_id', $ids);
    }

    /**
     * The rows with their source loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withSource(Builder $query): void
    {
        $query->with('source');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function latestActivityPerInbox(Builder $query): void
    {
        $query->groupBy('inbox_id')->selectRaw('inbox_id, max(created_at) as last_active_at');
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
    protected function beforeCursor(Builder $query, ChatMessage|null $cursor): void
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
    protected function olderThanCursor(Builder $query, ChatMessage|null $cursor): void
    {
        $query->where(fn (Builder $before) => $before->beforeCursor($cursor));
    }
}
