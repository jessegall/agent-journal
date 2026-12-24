<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\JournalLinks\Dto\NewInvite;
use Domain\JournalLinks\Enums\InviteRefusal;
use Domain\JournalLinks\Events\JournalInviteCancelled;
use Domain\JournalLinks\Events\JournalInviteCreated;
use Domain\JournalLinks\Events\JournalInviteEvent;
use Domain\JournalLinks\Events\JournalInviteUsed;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\Concerns\Api\JournalInviteRelationApi;
use Domain\JournalLinks\Resources\JournalInviteResource;
use Domain\JournalLinks\Support\LinkSecret;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * An invite that opens one chat with one other journal, once. Its code is given to the actor who makes it and only its
 * digest is kept.
 *
 * @property string $id
 * @property string $actor_id
 * @property \App\Engine\Options\ClearableOption<string> $journal_link_id
 * @property string $label
 * @property string $code_digest
 * @property Carbon $expires_at
 * @property \App\Engine\Options\ClearableOption<string> $cancelled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \Domain\JournalLinks\Models\JournalLink|null $journalLink
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> open()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withCode(string $code)
 * @mixin \Eloquent
 */
#[Table('journal_invites')]
#[ReloadSignal(JournalInviteEvent::class)]
final class JournalInvite extends RootModel
{
    use BelongsToOneActor;
    use JournalInviteRelationApi;

    /**
     * How many invites of one actor may be open at once.
     */
    public const int OPEN_LIMIT = 10;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'journal_link_id' => ClearableOption::class,
            'expires_at' => 'datetime',
            'cancelled_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new invite of the actor; refused while the actor has as many open as are allowed.
     */
    public static function create(Actor $actor, NewInvite $invite): self
    {
        // Two invites made at once wait for each other on the actor's row, so the limit holds.
        Models\Actor::query()->whereKey($actor->actorId())->lockForUpdate()->value('id');

        self::assertBelowLimit($actor);

        $created = new self();

        $created->setActor($actor);

        $created->fillFromData($invite);

        $created->save();

        $created->raise(new JournalInviteCreated($created->id, $created->actor_id));

        return $created;
    }

    // ----------[ Mutations ]----------

    /**
     * Closes the invite, so its link opens nothing any more; refused for one that is closed already.
     */
    public function cancel(): void
    {
        $this->assertOpen();

        $this->cancelled_at = now();

        $this->save();

        $this->raise(new JournalInviteCancelled($this->id, $this->actor_id));
    }

    /**
     * Uses the invite up for the link that was made with it; refused for one that is closed already.
     */
    public function assignJournalLink(JournalLink $link): void
    {
        $this->assertOpen();

        $this->setJournalLink($link);

        $this->save();

        $this->raise(new JournalInviteUsed($this->id, $this->actor_id));
    }

    /**
     * Why the invite opens nothing any more; none for one that still works.
     *
     * @return Option<InviteRefusal>
     */
    public function refusal(): Option
    {
        return match (true) {
            $this->journal_link_id->isDefined() => new Some(InviteRefusal::Used),
            $this->cancelled_at->isDefined() => new Some(InviteRefusal::Cancelled),
            $this->expires_at->isPast() => new Some(InviteRefusal::Expired),
            default => None::create(),
        };
    }

    // ----------[ Relations ]----------

    /**
     * The link another journal made with the invite.
     *
     * @return BelongsTo<JournalLink, $this>
     */
    public function journalLink(): BelongsTo
    {
        return $this->belongsTo(JournalLink::class);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): JournalInviteResource
    {
        return JournalInviteResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an invite that was used, cancelled or not used in time.
     */
    public function assertOpen(): void
    {
        foreach ($this->refusal() as $why) {
            throw JournalLinkRefused::inviteClosed($why);
        }
    }

    /**
     * Refuses another invite of an actor who has as many open as are allowed.
     */
    private static function assertBelowLimit(Actor $actor): void
    {
        if (self::query()->forActor($actor)->open()->count() >= self::OPEN_LIMIT) {
            throw JournalLinkRefused::tooManyInvites(self::OPEN_LIMIT);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the invites one of the actors made.
     *
     * @param  Builder<static>  $query
     * @param  list<string>  $actorIds
     * @return void
     */
    #[Scope]
    protected function forActorIds(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Limits the query to the invites that still work.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('journal_link_id')->whereNull('cancelled_at')->where('expires_at', '>', now());
    }

    /**
     * Limits the query to the invite the code belongs to.
     *
     * @param  Builder<self>  $query
     * @param  string  $code
     */
    #[Scope]
    protected function withCode(Builder $query, string $code): void
    {
        $query->where('code_digest', LinkSecret::digestOf($code));
    }

    /**
     * Orders the invites newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
