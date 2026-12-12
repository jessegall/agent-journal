<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Data\ScrollListData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\UpdateInboxData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\Events\InboxCreated;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\InboxUpdated;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Http\InboxFormFactory;
use Domain\Core\Inboxes\Models\Concerns\Api\InboxRelationApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * A place its members write messages in: the root of the Inboxes domain.
 *
 * @property string $id
 * @property string $label
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, InboxMember> $members
 * @property-read int|null $members_count
 * @property-read Collection<int, Message> $messages
 * @property-read int|null $messages_count
 * @property-read Collection<int, MessageReaction> $reactions
 * @property-read int|null $reactions_count
 * @property-read Collection<int, Upload> $uploads
 * @property-read int|null $uploads_count
 * @property-read int $unread_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> hiddenBy(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> shownTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withMember(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withUnreadCount(\App\Engine\Actors\Contracts\Actor $actor)
 *
 * @mixin \Eloquent
 */
#[Table('inboxes')]
final class Inbox extends RootModel implements ListedRecord, ReadableRecord
{
    use InboxRelationApi;
    use MatchesWords;

    protected const string WORDS_COLUMN = 'label';

    private const string READER_MESSAGES = 'Messages';

    private const string READER_META = 'Inbox';

    /**
     * The most messages one page of the inbox's reader shows; scrolling down reads the next page.
     */
    private const int MESSAGE_PAGE_LIMIT = 50;

    /**
     * The query value that names the page of messages, apart from the list's own page.
     */
    private const string MESSAGES_PAGE_NAME = 'messages_page';

    protected function casts(): array
    {
        return [
            'unread_count' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new inbox with no members yet.
     */
    public static function create(CreateInboxData $data): self
    {
        $inbox = new self();
        $inbox->label = $data->label;
        $inbox->save();
        $inbox->raise(new InboxCreated($inbox->id));

        return $inbox;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the inbox to the given values.
     */
    public function updateWith(UpdateInboxData $data): void
    {
        $this->label = $data->label;
        $this->save();
        $this->raise(new InboxUpdated($this->id));
    }

    /**
     * Removes the inbox; its members, messages, readers and uploads go with it through their cascading keys.
     */
    public function delete(): bool
    {
        $inboxId = $this->id;
        $deleted = (bool) parent::delete();
        $this->raise(new InboxDeleted($inboxId));

        return $deleted;
    }

    /**
     * Adds the actor to the inbox's members.
     */
    public function addMember(Actor $actor): void
    {
        $this->assertNotMember($actor);
        $this->createMember($actor);
        $this->raise(new InboxMemberAdded($this->id, $actor->getKey()));
    }

    /**
     * Removes the actor from the inbox's members.
     */
    public function removeMember(Actor $actor): void
    {
        $this->assertMember($actor);
        $this->members()->ofActor($actor)->delete();
        $this->raise(new InboxMemberRemoved($this->id, $actor->getKey()));
    }

    /**
     * Changes the actor's own membership of the inbox.
     */
    public function updateMember(Actor $actor, UpdateInboxMemberData $data): void
    {
        $this->assertMember($actor);
        $member = $this->members()->ofActor($actor)->firstOrFail();
        $member->updateWith($data);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor is a member of the inbox.
     */
    public function hasMember(Actor $actor): bool
    {
        return $this->members()->ofActor($actor)->exists();
    }

    // ----------[ Getters ]----------

    /**
     * The files given in the inbox whose name holds the words; every file for no words.
     *
     * @return Collection<int, Upload>
     */
    public function uploadsNamed(string $words): Collection
    {
        $uploads = $this->uploads()->get();

        return $uploads->filter(static fn (Upload $upload): bool => $words === '' || stripos($upload->name, $words) !== false)
            ->values();
    }

    /**
     * The folder of the uploads volume that holds the files given in the inbox.
     */
    public function uploadFolder(): string
    {
        $folder = strtolower($this->id);

        return "chats/{$folder}";
    }

    public function asResource(): InboxResource
    {
        return InboxResource::from($this);
    }

    /**
     * The inbox with its members; its messages scroll below it.
     */
    public function toRecordReader(): RecordReaderData
    {

        $inbox = $this->asResource();

        return RecordReaderData::titled($this->label)
            ->withMeta(self::READER_META)
            ->withPrimaryFormAction(InboxFormFactory::WRITE, InboxFormFactory::writeForm($inbox))
            ->withSecondaryFormAction(InboxFormFactory::RENAME, InboxFormFactory::renameForm($inbox))
            ->withSecondaryFormAction(InboxFormFactory::DELETE, InboxFormFactory::deleteForm($inbox));
    }

    /**
     * One page of the inbox's messages, newest first, as lines that grow by a page as the reader scrolls.
     *
     * @param  array<string, string>  $authorNames  the names of the members who write, by actor id
     * @return ScrollListData
     */
    public function messageScrollList(array $authorNames): ScrollListData
    {
        $page = $this->messages()
            ->newestFirst()
            ->simplePaginate(self::MESSAGE_PAGE_LIMIT, pageName: self::MESSAGES_PAGE_NAME)
            ->through(static fn (Message $message): ReaderLineData => $message->toReaderLine($authorNames));

        return ScrollListData::ofPage(self::READER_MESSAGES, $page);
    }

    /**
     * An inbox as an item of the inboxes list, linking to its page.
     */
    public function toListItem(): ListPageItemData
    {
        return ListPageItemData::of($this->id, $this->label, Icon::Speech, route('inboxes.show', $this->id));
    }

    /**
     * The inbox's messages, newest first.
     *
     * @return Collection<int, Message>
     */
    public function messagesNewestFirst(): Collection
    {
        return $this->messages()->newestFirst()->get();
    }

    /**
     * The ids of the messages another actor wrote that the actor has not read, oldest first.
     *
     * @return list<string>
     */
    public function unreadMessageIds(Actor $actor): array
    {
        return $this->messages()->unreadBy($actor)->oldestFirst()->pluck('id')->values()->all();
    }

    /**
     * The ids of the actors in the inbox.
     *
     * @return list<string>
     */
    public function memberActorIds(): array
    {
        return $this->members->pluck('actor_id')->values()->all();
    }

    /**
     * The uploads given with the inbox's messages, by the message each was given to.
     *
     * @return array<string, list<Upload>>
     */
    public function uploadsByMessage(): array
    {
        $uploadsByMessage = [];

        foreach ($this->uploads()->get() as $upload) {
            foreach ($upload->message_id as $messageId) {
                $uploadsByMessage[$messageId][] = $upload;
            }
        }

        return $uploadsByMessage;
    }

    /**
     * The reactions given to the inbox's messages, by the message each was given to.
     *
     * @return array<string, list<MessageReaction>>
     */
    public function reactionsByMessage(): array
    {
        $reactionsByMessage = [];

        foreach ($this->reactions()->get() as $reaction) {
            $reactionsByMessage[$reaction->message_id][] = $reaction;
        }

        return $reactionsByMessage;
    }

    /**
     * One of the inbox's uploads; refused when the inbox has none with the id.
     */
    public function uploadOrFail(string $uploadId): Upload
    {
        return $this->uploads()->findOrFail($uploadId);
    }

    /**
     * The inbox's message with the id; fails when it has none.
     */
    public function messageOrFail(string $messageId): Message
    {
        return $this->messages()->whereKey($messageId)->firstOrFail();
    }

    /**
     * The number the inbox's next message takes.
     */
    public function nextMessageNumber(): int
    {
        return (int) $this->messages()->max('number') + 1;
    }

    // ----------[ Relations ]----------

    /**
     * The reactions given to the inbox's messages.
     *
     * @return HasManyThrough<MessageReaction, Message, $this>
     */
    public function reactions(): HasManyThrough
    {
        return $this->hasManyThrough(MessageReaction::class, Message::class);
    }

    /**
     * The inbox's members.
     *
     * @return HasMany<InboxMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(InboxMember::class);
    }

    /**
     * The inbox's messages.
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * The inbox's uploads.
     *
     * @return HasMany<Upload, $this>
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Fails unless the actor is a member of the inbox.
     */
    public function assertMember(Actor $actor): void
    {
        if (! $this->hasMember($actor)) {
            throw InboxRefused::notMember($this->id, $actor->getKey());
        }
    }

    /**
     * Fails when the actor is a member of the inbox already.
     */
    private function assertNotMember(Actor $actor): void
    {
        if ($this->hasMember($actor)) {
            throw InboxRefused::alreadyMember($this->id, $actor->getKey());
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the inboxes the actor is a member of.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withMember(Builder $query, Actor $actor): void
    {
        $query->whereHas('members', static fn (Builder $members) => $members->where('actor_id', $actor->getKey()));
    }

    /**
     * Limits the query to the inboxes the actor is a member of and has not hidden from its open chats.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function shownTo(Builder $query, Actor $actor): void
    {
        $query->whereHas('members', static fn (Builder $members) => $members
            ->where('actor_id', $actor->getKey())
            ->where('is_hidden', false));
    }

    /**
     * Limits the query to the inboxes the actor hid from its open chats.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function hiddenBy(Builder $query, Actor $actor): void
    {
        $query->whereHas('members', static fn (Builder $members) => $members
            ->where('actor_id', $actor->getKey())
            ->where('is_hidden', true));
    }

    /**
     * Orders the inboxes newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Limits the messages to those the actor has not read.
     *
     * @param  Builder<Message>  $messages
     * @return Builder<Message>
     */
    private static function unreadMessagesOf(Builder $messages, Actor $actor): Builder
    {
        return $messages->unreadBy($actor);
    }

    /**
     * Adds to each inbox how many messages the actor has not read, as unread_count.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withUnreadCount(Builder $query, Actor $actor): void
    {
        $query->withCount(['messages as unread_count' => static fn (Builder $messages) => self::unreadMessagesOf($messages, $actor)]);
    }
}
