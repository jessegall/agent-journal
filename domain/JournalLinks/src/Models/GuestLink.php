<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\JournalLinks\Data\GuestInvitationData;
use Domain\JournalLinks\Data\GuestLinkReceiptData;
use Domain\JournalLinks\Data\GuestVisitData;
use Domain\JournalLinks\Dto\GuestRequested;
use Domain\JournalLinks\Dto\NewGuestLine;
use Domain\JournalLinks\Events\GuestJoined;
use Domain\JournalLinks\Events\GuestPresenceChanged;
use Domain\JournalLinks\Events\GuestVisitEnded;
use Domain\JournalLinks\Exceptions\GuestLinkRefused;
use Domain\JournalLinks\Resources\GuestLinkResource;
use Domain\JournalLinks\Support\GuestChatCache;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A link that lets one guest into one chat, waiting to be joined or joined.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $inviter_actor_id
 * @property ClearableOption<string> $guest_actor_id
 * @property string $handle
 * @property string|null $invite_digest
 * @property string|null $session_digest
 * @property string $role
 * @property bool $can_work
 * @property int $minutes
 * @property bool $with_earlier
 * @property int|null $after_number
 * @property int $generation
 * @property string $host
 * @property string $door
 * @property Carbon $join_by
 * @property ClearableOption<Carbon> $joined_at
 * @property Carbon|null $ends_at
 * @property ClearableOption<Carbon> $ended_at
 * @property int $chat_slot
 * @property int $journal_slot
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $tab
 * @property ClearableOption<Carbon> $seen_at
 * @property string|null $agent_name
 * @property bool $is_working
 * @property string|null $operation_id
 * @property int $joined_number
 *
 * @method static \App\Engine\Domains\ModelQuery<static> expired()
 * @method static \App\Engine\Domains\ModelQuery<static> forInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> invitedBy(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> madeBy(string $operationId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> reading(int $originalNumber, list<string> $seenIds)
 *
 * @mixin \Eloquent
 */
#[Table('journal_guest_links')]
final class GuestLink extends RootModel
{
    /**
     * A link is sent out by its id alone: who came in, the digests of its keys and how it works stay in the domain.
     *
     * @var list<string>
     */
    protected $hidden = [
        'inbox_id',
        'inviter_actor_id',
        'guest_actor_id',
        'handle',
        'invite_digest',
        'session_digest',
        'role',
        'can_work',
        'minutes',
        'with_earlier',
        'after_number',
        'generation',
        'host',
        'door',
        'join_by',
        'joined_at',
        'ends_at',
        'ended_at',
        'chat_slot',
        'journal_slot',
        'created_at',
        'updated_at',
        'tab',
        'seen_at',
        'agent_name',
        'is_working',
        'operation_id',
        'joined_number',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'guest_actor_id' => ClearableOption::class,
            'with_earlier' => 'boolean',
            'join_by' => 'datetime',
            'ends_at' => 'datetime',
            'seen_at' => ClearableOption::class.':datetime',
            'joined_at' => ClearableOption::class.':datetime',
            'ended_at' => ClearableOption::class.':datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new link that waits for its guest; as long as a visit lasts is how long it waits.
     */
    public static function create(GuestInvitationData $invitation): self
    {
        $link = new self();

        $link->fillFromData($invitation);

        $link->join_by = Carbon::now()->addMinutes($invitation->minutes);

        $link->save();

        $link->forgetGuestChats();

        return $link;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the link to the one session that claims it; false when another claimed it or it ended meanwhile.
     */
    public function join(GuestVisitData $visit): bool
    {
        $now = Carbon::now();

        $claim = [
            'session_digest' => $visit->sessionDigest,
            'guest_actor_id' => $visit->guestActorId,
            'after_number' => $visit->afterNumber,
            'joined_number' => $visit->joinedNumber,
            'invite_digest' => null,
            'joined_at' => $now,
            'ends_at' => $now->copy()->addMinutes($this->minutes),
            'updated_at' => $now,
        ];

        foreach ($visit->agentName as $name) {
            $claim['agent_name'] = $name;
        }

        $isClaimed = self::query()->whereKey($this->id)->notEnded()->whereNull('joined_at')->update($claim) === 1;

        if ($isClaimed) {
            $this->raise(new GuestJoined($this->id, $this->inviter_actor_id, $this->with_earlier, $this->chatId()));
        }

        return $isClaimed;
    }

    /**
     * Ends all access the link gives, and notifies the guest program.
     */
    public function end(): void
    {
        $now = Carbon::now();

        self::query()->whereKey($this->id)->notEnded()->update([
            'invite_digest' => null,
            'tab' => null,
            'seen_at' => null,
            'ended_at' => $now,
            'updated_at' => $now,
        ]);

        self::query()->whereKey($this->id)->selectRaw("pg_notify('guest_chat', id::text)")->get();

        $this->noteLeft();
    }

    /**
     * Raises that the visit of the link is over.
     */
    public function noteLeft(): void
    {
        $this->forgetGuestChats();

        $this->raise(new GuestVisitEnded($this->id, $this->chatId()));
    }

    /**
     * Has the journal look again which chats have a guest link, once the change is saved.
     */
    private function forgetGuestChats(): void
    {
        $this->getConnection()->afterCommit(app(GuestChatCache::class)->forget(...));
    }

    /**
     * Raises that the guest came or went.
     */
    public function notePresence(): void
    {
        $this->raise(new GuestPresenceChanged($this->id, $this->chatId()));
    }

    /**
     * Notifies the guest program that the chat of the inbox changed, once the change is committed.
     *
     * @param  string  $inboxId
     */
    public static function ring(string $inboxId): void
    {
        self::query()->forInbox($inboxId)->notEnded()->selectRaw("pg_notify('guest_chat', id::text)")->get();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether someone may still join by it.
     */
    public function isJoinable(): bool
    {
        return $this->joined_at->isEmpty() && $this->ended_at->isEmpty() && $this->join_by->isFuture();
    }

    /**
     * Whether the actor made the link with these choices.
     */
    private function isAskedBy(string $actorId, GuestRequested $requested): bool
    {
        return $this->inviter_actor_id === $actorId
            && $this->invite_digest === $requested->inviteDigest
            && $this->minutes === $requested->minutes
            && $this->with_earlier === $requested->withEarlier;
    }

    // ----------[ Getters ]----------

    /**
     * The receipt of the link for the very person who asked for it with the very same choices; refused for anyone else.
     */
    public function receiptFor(string $actorId, GuestRequested $requested): GuestLinkReceiptData
    {
        if (! $this->isAskedBy($actorId, $requested)) {
            throw GuestLinkRefused::closed();
        }

        return GuestLinkReceiptData::from([
            'operationId' => $this->operation_id,
            'handle' => $this->handle,
            'origin' => "https://{$this->host}",
            'minutes' => $this->minutes,
        ]);
    }

    /**
     * The id of its chat.
     *
     * @return Option<string>
     */
    private function chatId(): Option
    {
        return new Some($this->inbox_id);
    }

    /**
     * Keeps whether a message typed on the page of the chat still waits for its answer, as guests see it.
     */
    public static function noteWork(NewGuestLine $line): void
    {
        self::query()->forInbox($line->inboxId)->notEnded()->reading($line->originalNumber, $line->seenIds)
            ->update(['is_working' => $line->messageId === $line->originalMessageId]);
    }

    /**
     * Stops showing the guests of the chat that an agent works there, and notifies the guest program when that changed.
     */
    public static function stopWork(string $inboxId): void
    {
        $stopped = self::query()->forInbox($inboxId)->notEnded()->where('is_working', true)
            ->update(['is_working' => false]);

        if ($stopped > 0) {
            self::ring($inboxId);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): GuestLinkResource
    {
        return GuestLinkResource::from(['id' => $this->id]);
    }

    /**
     * Keeps the link that the request with the id made.
     *
     * @param  Builder<self>  $query
     * @param  string  $operationId
     */
    #[Scope]
    protected function madeBy(Builder $query, string $operationId): void
    {
        $query->where('operation_id', $operationId);
    }

    /**
     * Keeps the links of the chat.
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
     * Keeps the links whose guest reads what began with the message of this number.
     *
     * @param  Builder<self>  $query
     * @param  int  $originalNumber
     * @param  list<string>  $seenIds  the links its writer saw
     */
    #[Scope]
    protected function reading(Builder $query, int $originalNumber, array $seenIds): void
    {
        $query->where('after_number', '<', $originalNumber)->where(
            static fn (Builder $seen): Builder => $seen->where('joined_number', '>=', $originalNumber)
                ->orWhereIn('id', $seenIds),
        );
    }

    /**
     * Keeps the links the actor made.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function invitedBy(Builder $query, string $actorId): void
    {
        $query->where('inviter_actor_id', $actorId);
    }

    /**
     * Keeps the links whose time is up: a visit that is over, or an invitation nobody took.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function expired(Builder $query): void
    {
        $query->where(static fn (Builder $over) => $over
            ->where('ends_at', '<=', Carbon::now())
            ->orWhere(static fn (Builder $unused) => $unused->whereNull('joined_at')->where('join_by', '<=', Carbon::now())));
    }

    /**
     * Keeps the links that were not ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notEnded(Builder $query): void
    {
        $query->whereNull('ended_at');
    }
}
