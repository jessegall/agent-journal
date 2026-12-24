<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\JournalLinks\Dto\HeardJournal;
use Domain\JournalLinks\Dto\JoinedHost;
use Domain\JournalLinks\Dto\NewGuestLink;
use Domain\JournalLinks\Dto\NewHostLink;
use Domain\JournalLinks\Dto\NewLinkChange;
use Domain\JournalLinks\Dto\NewLinkedMessage;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\JournalLinkState;
use Domain\JournalLinks\Enums\LinkChangeKind;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Events\JournalHeard;
use Domain\JournalLinks\Events\JournalJoined;
use Domain\JournalLinks\Events\JournalLinkCreated;
use Domain\JournalLinks\Events\JournalLinkEnded;
use Domain\JournalLinks\Events\JournalLinkEvent;
use Domain\JournalLinks\Events\JournalWentAway;
use Domain\JournalLinks\Events\LinkedMessageHeld;
use Domain\JournalLinks\Events\LinkedMessagesDelivered;
use Domain\JournalLinks\Events\LinkWorkChanged;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\Concerns\Api\JournalLinkRelationApi;
use Domain\JournalLinks\Resources\JournalLinkResource;
use Domain\JournalLinks\Support\ContractVersion;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Domain\JournalLinks\Support\LinkSecret;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;
use SensitiveParameter;

/**
 * One chat shared with one other journal: who shared it here, how the line is and how far each side is.
 *
 * @property string $id
 * @property ClearableOption<string> $inbox_id
 * @property string $actor_id
 * @property JournalLinkRole $role
 * @property JournalLinkState $state
 * @property string $journal_name
 * @property ClearableOption<string> $address
 * @property ClearableOption<string> $host_link_id
 * @property ClearableOption<string> $key_digest
 * @property ClearableOption<string> $key_reference
 * @property ClearableOption<string> $code_digest
 * @property list<string> $known_kinds
 * @property int $last_number
 * @property int $delivered_number
 * @property int $received_number
 * @property int $failed_tries
 * @property bool $may_work
 * @property ClearableOption<string> $heard_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<LinkEnding> $ending
 * @property ClearableOption<string> $ended_at
 * @property-read Inbox|null $inbox
 * @property-read Collection<int, LinkChange> $linkChanges
 * @property-read int|null $link_changes_count
 * @property-read Collection<int, LinkedMessage> $linkedMessages
 * @property-read int|null $linked_messages_count
 * @property-read Collection<int, RemoteMember> $members
 * @property-read int|null $members_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> onlyTalking()
 * @method static \App\Engine\Domains\ModelQuery<static> openAs(\Domain\JournalLinks\Enums\JournalLinkRole $role)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unheardSince(\Domain\JournalLinks\Enums\JournalLinkState $state, \Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> withCode(string $code)
 * @method static \App\Engine\Domains\ModelQuery<static> withHostToAsk()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutChat()
 *
 * @mixin \Eloquent
 */
#[Table('journal_links')]
#[ReloadSignal(JournalLinkEvent::class)]
final class JournalLink extends RootModel
{
    use BelongsToOneActor;
    use JournalLinkRelationApi;

    /**
     * How many chats the journal shares with others at once.
     */
    public const int LIMIT = 20;

    /**
     * How many tries in a row fail before the other journal counts as away.
     */
    private const int TRIES_BEFORE_AWAY = 3;

    /**
     * How many of the newest messages that wait the chat shows as waiting.
     */
    private const int WAITING_SHOWN = 100;

    /**
     * How many hours a guest that left goes on telling a host it cannot reach.
     */
    private const int HOURS_TO_TELL = 24;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'last_number' => 0,
        'delivered_number' => 0,
        'received_number' => 0,
        'failed_tries' => 0,
        'may_work' => false,
    ];

    /**
     * {@inheritDoc}
     *
     * @column known_kinds list<string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'inbox_id' => ClearableOption::class,
            'role' => JournalLinkRole::class,
            'state' => JournalLinkState::class,
            'address' => ClearableOption::class,
            'host_link_id' => ClearableOption::class,
            'key_digest' => ClearableOption::class,
            'key_reference' => ClearableOption::class,
            'code_digest' => ClearableOption::class,
            'known_kinds' => 'array',
            'may_work' => 'boolean',
            'heard_at' => ClearableOption::class,
            'ending' => ClearableOption::asCast(LinkEnding::class),
            'ended_at' => ClearableOption::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function booted(): void
    {
        self::created(self::forgetLinkedJournals(...));
    }

    // ----------[ Constructors ]----------

    /**
     * The link of a chat of the actor that another journal joined with an invite, which is on line at once; refused
     * while the journal has as many as are allowed.
     */
    public static function createForHost(Actor $actor, InboxContract $inbox, NewHostLink $joined): self
    {
        self::assertHasRoom();

        $link = new self();

        $link->setActor($actor);
        $link->setInbox($inbox);

        $link->fillFromData($joined);

        $link->role = JournalLinkRole::Host;
        $link->state = JournalLinkState::Active;
        $link->heard_at = now();

        $link->save();

        $link->raise(new JournalLinkCreated($link->id, $link->actor_id));

        return $link;
    }

    /**
     * The link of the actor to a journal it asks to be let in by; refused while the journal has as many as are allowed.
     */
    public static function createForGuest(Actor $actor, NewGuestLink $asked): self
    {
        self::assertHasRoom();

        $link = new self();

        $link->setActor($actor);

        $link->fillFromData($asked);

        $link->role = JournalLinkRole::Guest;
        $link->state = JournalLinkState::Joining;
        $link->known_kinds = [];

        $link->save();

        $link->raise(new JournalLinkCreated($link->id, $link->actor_id));

        return $link;
    }

    // ----------[ Mutations ]----------

    /**
     * Puts the link on line with its chat here, once the other journal let this one in.
     */
    public function join(InboxContract $inbox, JoinedHost $host): void
    {
        $this->changeState(JournalLinkState::Active);

        $this->setInbox($inbox);

        $this->fillFromData($host);

        $this->heard_at = now();

        $this->save();

        $this->raise(new JournalJoined($this->id, $this->actor_id));
    }

    /**
     * Keeps that the other journal was heard now and what it says about itself; refused once the link ended.
     */
    public function hear(HeardJournal $heard): void
    {
        $this->changeState(JournalLinkState::Active);

        $this->fillFromData($heard);

        $this->failed_tries = 0;
        $this->heard_at = now();

        $isShown = $this->isDirty(['state', 'journal_name']);

        $this->save();

        if ($isShown) {
            $this->raise(new JournalHeard($this->id, $this->actor_id, $this->chatId()));
        }
    }

    /**
     * Keeps that a message changed here until the other journal has it; nothing when it waits already, or when the other
     * journal does not understand such a change.
     */
    public function noteChange(NewLinkChange $new): void
    {
        $isKnown = in_array($new->kind->value, $this->known_kinds, true);

        if (! $isKnown || $this->isWaiting($new)) {
            return;
        }

        $isNew = $new->kind->is(LinkChangeKind::Written)
            && $this->linkedMessages()->forMessage($new->messageId)->doesntExist();

        if ($isNew) {
            $this->createLinkedMessage(NewLinkedMessage::ours($new->messageId));
        }

        $this->last_number++;

        $this->save();

        $this->createLinkChange($new);

        if ($this->state->is(JournalLinkState::Away)) {
            $this->raise(new LinkedMessageHeld($this->id, $this->actor_id, $this->chatId()));
        }
    }

    /**
     * Whether the newest that waits about the same thing already says this.
     */
    private function isWaiting(NewLinkChange $new): bool
    {
        return $this->linkChanges()
            ->aboutSameAs($new)
            ->reorder('number', 'desc')
            ->option()
            ->filter(static fn (LinkChange $newest): bool => $newest->kind->is($new->kind))
            ->isDefined();
    }

    /**
     * Forgets the changes the other journal has, up to the number. One that was put back from an older copy of itself
     * may be asked for a number it gave before, so the count here never stays behind.
     */
    public function acknowledge(int $received): void
    {
        $delivered = $this->linkChanges()
            ->upTo($received)
            ->where('kind', LinkChangeKind::Written)
            ->pluck('message_id')
            ->values()
            ->all();

        $this->linkedMessages()->waitingAmong($delivered)->update(['delivered_at' => now()]);
        $this->linkChanges()->upTo($received)->delete();

        $this->last_number = max($this->last_number, $received);
        $this->delivered_number = max($this->delivered_number, $received);

        $this->save();

        if ($delivered !== []) {
            $this->raise(new LinkedMessagesDelivered($this->id, $this->actor_id, $this->chatId()));
        }
    }

    /**
     * Keeps which message here is the one of the other journal.
     */
    public function linkTheirs(string $messageId, string $sharedId, int $revision): void
    {
        foreach ($this->linkedMessages()->withSharedId($sharedId)->option() as $known) {
            $known->keepRevision($revision);

            return;
        }

        $this->createLinkedMessage(NewLinkedMessage::theirs($messageId, $sharedId, $revision));
    }

    /**
     * Counts a try that did not reach the other journal, which is away after a few in a row.
     */
    public function noteFailedTry(): void
    {
        $this->failed_tries++;

        $this->save();

        if ($this->failed_tries >= self::TRIES_BEFORE_AWAY && $this->state->is(JournalLinkState::Active)) {
            $this->markAway();
        }
    }

    /**
     * Keeps that the other journal is not heard now.
     */
    public function markAway(): void
    {
        $this->changeState(JournalLinkState::Away);

        $this->save();

        $this->raise(new JournalWentAway($this->id, $this->actor_id, $this->chatId()));
    }

    /**
     * Closes the link for good, from this side. What still waited goes, and the chat stays. A guest keeps its key, to
     * tell the host.
     */
    public function leave(LinkEnding $why = LinkEnding::Here): void
    {
        $this->changeState(JournalLinkState::Ended);

        $this->ending = $why;
        $this->ended_at = now();

        $this->save();

        $this->linkChanges()->delete();

        $this->raise(new JournalLinkEnded($this->id, $this->actor_id, $this->chatId()));
    }

    /**
     * Closes the link for good, or finishes leaving it, and forgets its key.
     */
    public function end(LinkEnding $why): void
    {
        if ($this->state->isNot(JournalLinkState::Ended)) {
            $this->leave($why);
        }

        $this->key_reference = None::create();

        $this->save();
    }

    // ----------[ Relations ]----------

    /**
     * The chat here; none once it was deleted.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * Who takes part from the other journal, also those who left.
     *
     * @return HasMany<RemoteMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(RemoteMember::class);
    }

    /**
     * What changed here and waits for the other journal, the first one first.
     *
     * @return HasMany<LinkChange, $this>
     */
    public function linkChanges(): HasMany
    {
        return $this->hasMany(LinkChange::class)->orderBy('number');
    }

    /**
     * The messages that stand in both journals.
     *
     * @return HasMany<LinkedMessage, $this>
     */
    public function linkedMessages(): HasMany
    {
        return $this->hasMany(LinkedMessage::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the key opens this link.
     */
    public function isOpenedBy(string $key): bool
    {
        return hash_equals($this->key_digest->getOrElse(''), LinkSecret::digestOf($key));
    }

    /**
     * Whether nothing goes over the link any more: it ended, or its chat was deleted.
     */
    public function hasEnded(): bool
    {
        return $this->state->is(JournalLinkState::Ended) || $this->inbox_id->isEmpty();
    }

    /**
     * Whether someone here left so long ago that the host is told no more.
     */
    public function isLeftLongAgo(): bool
    {
        return $this->state->is(JournalLinkState::Ended)
            && $this->updated_at?->isBefore(now()->subHours(self::HOURS_TO_TELL)) === true;
    }

    // ----------[ Getters ]----------

    /**
     * Keeps whether the agents here may work for what is asked in the chat.
     */
    public function letAgentsWork(bool $mayWork): void
    {
        $this->may_work = $mayWork;

        $this->save();

        $this->raise(new LinkWorkChanged($this->id, $this->actor_id, $this->chatId()));
    }

    /**
     * The inbox of the chat here; none once it was deleted.
     *
     * @return Option<string>
     */
    public function chatId(): Option
    {
        return Option::fromValue($this->inbox_id->getOrElse(null));
    }

    /**
     * Whether the other journal takes the files of a message.
     */
    public function takesFiles(): bool
    {
        return in_array(ContractVersion::FILES, $this->known_kinds, true);
    }

    /**
     * The messages written here that the other journal did not get yet, the newest ones.
     *
     * @return list<string>
     */
    public function waitingMessageIds(): array
    {
        return $this->linkedMessages()->notDelivered()->latest()->limit(self::WAITING_SHOWN)
            ->pluck('message_id')->values()->all();
    }

    /**
     * At which seconds of this minute the other journal is asked: every ten while it answers, once a minute while it is
     * away, and once in ten minutes after a day.
     *
     * @param  CarbonInterface  $now
     * @return list<int>
     */
    public function triesIn(CarbonInterface $now): array
    {
        if ($this->state->is(JournalLinkState::Active) && $this->inbox_id->isDefined()) {
            return range(0, 50, 10);
        }

        $isLongAway = $this->heard_at
            ->map(Carbon::parse(...))
            ->filter(static fn (Carbon $heard): bool => $heard->isAfter($now->subDay()))
            ->isEmpty();

        return $isLongAway && $now->minute % 10 !== 0 ? [] : [0];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): JournalLinkResource
    {
        return JournalLinkResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses another link while the journal has as many as are allowed.
     */
    private static function assertHasRoom(): void
    {
        if (self::query()->notEnded()->count() >= self::LIMIT) {
            throw JournalLinkRefused::tooManyLinks(self::LIMIT);
        }
    }

    /**
     * Refuses a step the link cannot take from its state.
     */
    private function assertMayBecome(JournalLinkState $next): void
    {
        if (! $this->state->canBecome($next)) {
            throw JournalLinkRefused::impossibleStep();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the links something may still go over.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notEnded(Builder $query): void
    {
        $query->whereNotNull('inbox_id')->whereNot('state', JournalLinkState::Ended);
    }

    /**
     * Limits the query to the links in whose chat the agents here may only talk.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onlyTalking(Builder $query): void
    {
        $query->where('may_work', false);
    }

    /**
     * Limits the query to the link of the chat.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function forInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Limits the query to the links this journal has the role in that were let in and did not end.
     *
     * @param  Builder<self>  $query
     * @param  JournalLinkRole  $role
     */
    #[Scope]
    protected function openAs(Builder $query, JournalLinkRole $role): void
    {
        $query->notEnded()->where('role', $role)->whereNot('state', JournalLinkState::Joining);
    }

    /**
     * Limits the query to the links whose host is asked: those that are open, and those that were left while the host
     * does not know it yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withHostToAsk(Builder $query): void
    {
        $query->where('role', JournalLinkRole::Guest)
            ->whereNot('state', JournalLinkState::Joining)
            ->whereNotNull('key_reference');
    }

    /**
     * Limits the query to the links whose chat was deleted while they were open.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutChat(Builder $query): void
    {
        $query->whereNull('inbox_id')->whereNotIn('state', [JournalLinkState::Joining, JournalLinkState::Ended]);
    }

    /**
     * Limits the query to the links in the state whose other journal was not heard since the time.
     *
     * @param  Builder<self>  $query
     * @param  JournalLinkState  $state
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function unheardSince(Builder $query, JournalLinkState $state, CarbonInterface $time): void
    {
        $query->where('state', $state)->where('heard_at', '<', $time);
    }

    /**
     * Limits the query to the link that was joined with the code.
     *
     * @param  Builder<self>  $query
     * @param  string  $code
     */
    #[Scope]
    protected function withCode(Builder $query, #[SensitiveParameter] string $code): void
    {
        $query->where('code_digest', LinkSecret::digestOf($code));
    }

    // ----------[ Internals ]----------

    /**
     * Has the journal look again whether it shares chats, once the new link is saved.
     */
    private static function forgetLinkedJournals(self $link): void
    {
        $link->getConnection()->afterCommit(app(LinkedJournalsCache::class)->forget(...));
    }

    /**
     * Brings the link in the state; nothing for one that is in it already.
     */
    private function changeState(JournalLinkState $next): void
    {
        if ($this->state->is($next)) {
            return;
        }

        $this->assertMayBecome($next);

        $this->state = $next;
    }
}
