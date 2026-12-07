<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Policies\InboxPolicy;
use App\Messages\Models\Message;
use App\Profiles\Models\ScriptEditorBinding;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Concerns\IsReadOnly;
use App\Support\Eloquent\Contracts\RootModel;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Models\Concerns\Api\ChatRelationApi;
use Domain\Chat\Models\Concerns\HoldsChatEntries;
use Domain\Chat\Resources\ChatResource;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Exceptions\MessageMissing;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * An inbox seen as a chat: the same record, with the records a chat has of its own, such as the marks shown in it.
 *
 * @property-read Collection<int, ActivityMark> $marks
 * @property-read Collection<int, DockEntry> $dockEntries
 * @property-read ScriptEditorBinding|null $scriptEditor
 * @property-read Inbox $inbox
 */
#[UsePolicy(InboxPolicy::class)]
final class Chat extends Inbox implements RootModel
{
    use ChatRelationApi;
    use HoldsChatEntries;
    use IsReadOnly;

    protected $table = 'inboxes';

    // ----------[ Constructors ]----------

    /**
     * The inbox seen as a chat: the same record, read from what the inbox already holds, with no query.
     */
    public static function createForInbox(Inbox $inbox): self
    {
        return new self()->newFromBuilder($inbox->getRawOriginal());
    }

    // ----------[ Getters ]----------

    /**
     * The chat as its one Resource, the value it is sent out as.
     */
    public function asResource(): ChatResource
    {
        return ChatResource::from($this);
    }

    /**
     * The inbox's own relationships, such as its members, keep naming it as the inbox it is.
     */
    public function getForeignKey(): string
    {
        return 'inbox_id';
    }

    /**
     * The entry that docks the source in this chat, none when it is not docked here.
     *
     * @return Option<DockEntry>
     */
    public function dockEntryOf(DockIdentity $source): Option
    {
        return Option::fromValue($this->dockEntries()->ofSource($source)->first());
    }

    /**
     * The first entries of the chat's dock in the order they were docked.
     *
     * @return Collection<int, DockEntry>
     */
    public function dockEntriesByAssignedAt(int $limit): Collection
    {
        return $this->dockEntries()->byAssignedAt()->limit($limit)->get();
    }

    /**
     * The entries docked before the given one, newest first; the newest of all when none is given.
     *
     * @return Collection<int, DockEntry>
     */
    public function dockEntriesOlderThan(string|null $assignedAt, string|null $entryId, int $limit): Collection
    {
        return $this->dockEntries()->olderThan($assignedAt, $entryId)->newestAssignedFirst()->limit($limit)->get();
    }

    /**
     * The owner's pin of the message in this chat, none when the owner has not pinned it.
     *
     * @return Option<MessagePin>
     */
    public function pinOf(ActorReference $owner, string $messageId): Option
    {
        return Option::fromValue($this->pins()->ownedBy($owner)->ofMessageId($messageId)->first());
    }

    /**
     * The mark that stands for the source in this chat, none when the source was never shown here.
     *
     * @return Option<ActivityMark>
     */
    public function markOf(RecordIdentity $source): Option
    {
        return Option::fromValue($this->marks()->forSource($source)->first());
    }

    // ----------[ Relations ]----------

    /**
     * The inbox this chat is, as the record that may be changed.
     *
     * @return HasOne<Inbox, $this>
     */
    public function inbox(): HasOne
    {
        return $this->hasOne(Inbox::class, 'id', 'id');
    }

    /**
     * The entries the chat shows: its messages, questions and marks.
     *
     * @return HasMany<ChatMessage, $this>
     */
    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'inbox_id');
    }

    /**
     * @return HasMany<MessagePin, $this>
     */
    public function pins(): HasMany
    {
        return $this->hasMany(MessagePin::class, 'chat_id');
    }

    /**
     * @return HasMany<DockEntry, $this>
     */
    public function dockEntries(): HasMany
    {
        return $this->hasMany(DockEntry::class, 'chat_id');
    }

    /**
     * The script editor this inbox belongs to, when it is one's inbox.
     *
     * @return HasOne<ScriptEditorBinding, $this>
     */
    public function scriptEditor(): HasOne
    {
        return $this->hasOne(ScriptEditorBinding::class, 'chat_id');
    }

    /**
     * The agents that keep this inbox as their own mail inbox.
     *
     * @return HasMany<Agent, $this>
     */
    public function defaultingAgents(): HasMany
    {
        return $this->hasMany(Agent::class, 'default_inbox_id');
    }

    /**
     * The users that keep this inbox as their own mail inbox.
     *
     * @return HasMany<User, $this>
     */
    public function defaultingUsers(): HasMany
    {
        return $this->hasMany(User::class, 'default_inbox_id');
    }

    /**
     * @return HasMany<ActivityMark, $this>
     */
    public function marks(): HasMany
    {
        return $this->hasMany(ActivityMark::class, 'chat_id');
    }

    /**
     * Whether the actor is a member of this chat while it stays: not being removed and no script editor's inbox.
     */
    public function isAttachedTo(ActorReference $actor): bool
    {
        return ! $this->is_removing && $this->scriptEditor === null && $this->hasActiveMember($actor);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a message that is not in this chat.
     *
     * @throws MessageMissing
     */
    public function assertHasMessage(string $messageId): void
    {
        if ($this->messages()->find($messageId) === null) {
            throw MessageMissing::forId($messageId);
        }
    }

    /**
     * Refuses an actor who is no member of the chat, and a script editor's inbox, which is no chat to dock in.
     *
     * @throws ChatUnavailable
     */
    public function assertAttached(ActorReference $actor): void
    {
        if (! $this->isAttachedTo($actor)) {
            throw ChatUnavailable::notAttached($this->id);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * These chats, each with its question entries loaded.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function withQuestionEntries(Builder $query, array $ids): void
    {
        $query->whereKey($ids)
            ->with(['chatMessages' => static fn (HasMany $entries) => $entries->ofType(ChatMessageType::Question)]);
    }

    /**
     * The chat that shows an entry of the source.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function showingSource(Builder $query, RecordIdentity $source): void
    {
        $query->whereHas('chatMessages', static fn (Builder $entries) => $entries->forSourceKey($source->type, $source->id));
    }

    /**
     * The chats that dock the record of that type and id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dockingRecord(Builder $query, string $type, string $id): void
    {
        $source = new DockIdentity($type, $id);

        $query->whereHas('dockEntries', static fn (Builder $entries) => $entries->ofSource($source));
    }

    /**
     * The chats the conversation list shows: not being removed, unnamed, no script editor's inbox and no actor's own
     * mail inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function conversations(Builder $query): void
    {
        $query->active()
            ->unnamed()
            ->whereDoesntHave('scriptEditor')
            ->whereDoesntHave('defaultingAgents')
            ->whereDoesntHave('defaultingUsers');
    }

    /**
     * The chats that are no script editor's inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutScriptEditor(Builder $query): void
    {
        $query->whereDoesntHave('scriptEditor');
    }

    /**
     * The newest chats, at most the number given, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestUpTo(Builder $query, int $limit): void
    {
        $query->newestFirst()->limit($limit);
    }

    /**
     * The oldest chats, at most the number given, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestUpTo(Builder $query, int $limit): void
    {
        $query->oldestFirst()->limit($limit);
    }

    /**
     * The chat of the inbox: an inbox has one chat, and it is that inbox's own row.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forInbox(Builder $query, string $inboxId): void
    {
        $query->whereKey($inboxId);
    }
}
