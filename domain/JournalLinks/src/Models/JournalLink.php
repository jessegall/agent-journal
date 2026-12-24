<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\JournalLinks\Dto\HeardJournal;
use Domain\JournalLinks\Dto\JoinedHost;
use Domain\JournalLinks\Dto\NewGuestLink;
use Domain\JournalLinks\Dto\NewHostLink;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\JournalLinkState;
use Domain\JournalLinks\Events\JournalHeard;
use Domain\JournalLinks\Events\JournalJoined;
use Domain\JournalLinks\Events\JournalLinkCreated;
use Domain\JournalLinks\Events\JournalLinkEvent;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\Concerns\Api\JournalLinkRelationApi;
use Domain\JournalLinks\Resources\JournalLinkResource;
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
 * @property \App\Engine\Options\ClearableOption<string> $inbox_id
 * @property string $actor_id
 * @property JournalLinkRole $role
 * @property JournalLinkState $state
 * @property string $journal_name
 * @property \App\Engine\Options\ClearableOption<string> $address
 * @property \App\Engine\Options\ClearableOption<string> $host_link_id
 * @property \App\Engine\Options\ClearableOption<string> $key_digest
 * @property \App\Engine\Options\ClearableOption<string> $key_reference
 * @property \App\Engine\Options\ClearableOption<string> $code_digest
 * @property list<string> $known_kinds
 * @property int $last_number
 * @property int $delivered_number
 * @property int $received_number
 * @property int $failed_tries
 * @property bool $may_work
 * @property \App\Engine\Options\ClearableOption<string> $heard_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Inbox|null $inbox
 * @property-read Collection<int, \Domain\JournalLinks\Models\RemoteMember> $members
 * @property-read int|null $members_count
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withCode(string $code)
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

        $this->heard_at = now();

        $isShown = $this->isDirty(['state', 'journal_name']);

        $this->save();

        if ($isShown) {
            $this->raise(new JournalHeard($this->id, $this->actor_id));
        }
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

    // ----------[ Getters ]----------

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
