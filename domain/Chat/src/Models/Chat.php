<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Agents\Contracts\EditorBinding;
use App\Agents\Models\Agent;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Inboxes\Models\InboxMemberSet;
use App\Messages\Models\Message;
use App\Messages\Models\Upload;
use App\Deprecated\Models\Support\Attributes\ReadOnlyRelation;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Concerns\IsReadOnly;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Models\SessionTurn;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\Concerns\Api\ChatRelationApi;
use Domain\Chat\Models\Concerns\HoldsChatEntries;
use Domain\Chat\Resources\ChatResource;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Exceptions\MessageMissing;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * An inbox seen as a chat: the same record, with the records a chat has of its own, such as the marks shown in it.
 *
 * @property string $id
 * @property string|null $name
 * @property string $label
 * @property bool $forwards_members
 * @property int $last_message_number
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property bool $is_removing
 * @property-read string $active_member_key
 * @property-read Collection<int, InboxMember> $activeMembers
 * @property-read int|null $active_members_count
 * @property-read Collection<int, ChatMessage> $chatMessages
 * @property-read int|null $chat_messages_count
 * @property-read Collection<int, Agent> $defaultInboxAgents
 * @property-read int|null $default_inbox_agents_count
 * @property-read Collection<int, User> $defaultInboxUsers
 * @property-read int|null $default_inbox_users_count
 * @property-read Collection<int, Agent> $defaultingAgents
 * @property-read int|null $defaulting_agents_count
 * @property-read Collection<int, User> $defaultingUsers
 * @property-read int|null $defaulting_users_count
 * @property-read Collection<int, DockEntry> $dockEntries
 * @property-read int|null $dock_entries_count
 * @property-read Option<EditorBinding> $editor_binding
 * @property-read Inbox|null $inbox
 * @property-read ChatMessage|null $latestChatMessage
 * @property-read Collection<int, ActivityMark> $marks
 * @property-read int|null $marks_count
 * @property-read InboxMemberSet|null $memberSet
 * @property-read Collection<int, InboxMember> $members
 * @property-read int|null $members_count
 * @property-read Collection<int, Message> $messages
 * @property-read int|null $messages_count
 * @property-read Collection<int, MessagePin> $pins
 * @property-read int|null $pins_count
 * @property-read Collection<int, ProcessCard> $processCards
 * @property-read int|null $process_cards_count
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, SessionTurn> $thinkingTurns
 * @property-read int|null $thinking_turns_count
 * @property-read Collection<int, Upload> $uploads
 * @property-read int|null $uploads_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class Chat extends Inbox implements RootModel
{
    use ChatRelationApi;
    use HoldsChatEntries;
    use IsReadOnly;

    /**
     * The most turns whose thinking a chat shows.
     */
    public const int THINKING_TURN_LIMIT = 20;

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
        $pins = $this->pins()->ownedBy($owner)->get();

        return Option::fromValue($pins->firstWhere('message_id', $messageId));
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

    /**
     * The chat's mark of this id, none when the chat has no such mark.
     *
     * @return Option<ActivityMark>
     */
    public function activityMarkOf(string $id): Option
    {
        return Option::fromValue($this->marks()->find($id));
    }

    /**
     * The card the run shows in this chat, none when the run has no card here.
     *
     * @return Option<ProcessCard>
     */
    public function processCardOf(string $runId): Option
    {
        return Option::fromValue($this->processCards()->find($runId));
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
     * The turns that answer in this chat and showed thinking, newest first.
     *
     * @return HasMany<SessionTurn, $this>
     */
    #[ReadOnlyRelation]
    public function thinkingTurns(): HasMany
    {
        return $this->hasMany(SessionTurn::class, 'reply_inbox_id')->showingThinking()->limit(self::THINKING_TURN_LIMIT);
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
     * The entry of the chat that appeared or changed last.
     *
     * @return HasOne<ChatMessage, $this>
     */
    public function latestChatMessage(): HasOne
    {
        return $this->hasOne(ChatMessage::class, 'inbox_id')->latestOfMany(['updated_at', 'id']);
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
     * The cards of the runs that show in this chat.
     *
     * @return HasMany<ProcessCard, $this>
     */
    public function processCards(): HasMany
    {
        return $this->hasMany(ProcessCard::class, 'inbox_id');
    }

    /**
     * Whether the actor is a member of this chat while it stays: not being removed and no script editor's inbox.
     */
    public function isAttachedTo(ActorReference $actor): bool
    {
        return ! $this->is_removing && ! $this->hasScriptEditor() && $this->hasActiveMember($actor);
    }

    private function hasScriptEditor(): bool
    {
        return $this->relationResolver(self::class, 'scriptEditor') !== null
            && $this->scriptEditor()->exists();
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

    // ----------[ Scopes ]----------

    /**
     * These chats, each with its question entries loaded.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope, ResolverNarrowing]
    protected function withQuestionEntries(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereKey($flatIds)
            ->with(['chatMessages' => static fn (HasMany $entries) => $entries->ofType(ChatMessageType::Question)]);
    }

    /**
     * The chat that shows an entry of the source.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function showingSource(Builder $query, RecordIdentity $source): void
    {
        $query->whereHas('chatMessages', static fn (Builder $entries) => $entries->forSourceKey($source->type, $source->id));
    }

    /**
     * The chat that holds the run's card.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function holdingRunCard(Builder $query, string $runId): void
    {
        $query->whereHas('processCards', static fn (Builder $cards) => $cards->whereKey($runId));
    }

    /**
     * The chats that dock the record of that type and id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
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
    #[Scope, ResolverNarrowing]
    protected function conversations(Builder $query): void
    {
        $query->active()
            ->unnamed()
            ->withoutScriptEditor()
            ->whereDoesntHave('defaultingAgents')
            ->whereDoesntHave('defaultingUsers');
    }

    /**
     * The chats that are no script editor's inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withoutScriptEditor(Builder $query): void
    {
        if ($this->relationResolver(self::class, 'scriptEditor') !== null) {
            $query->whereDoesntHave('scriptEditor');
        }
    }

    /**
     * The newest chats, at most the number given, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function newestUpTo(Builder $query, int $limit): void
    {
        $query->newestFirst()->limit($limit);
    }

    /**
     * The oldest chats, at most the number given, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function oldestUpTo(Builder $query, int $limit): void
    {
        $query->oldestFirst()->limit($limit);
    }

    /**
     * The chat of the inbox: an inbox has one chat, and it is that inbox's own row.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function forInbox(Builder $query, string $inboxId): void
    {
        $query->whereKey($inboxId);
    }
}
