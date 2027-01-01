<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Models;

use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Data\LoanListItemData;
use Acme\TestLibrary\Loans\Events\LoanCreated;
use Acme\TestLibrary\Loans\Events\LoanEvent;
use Acme\TestLibrary\Loans\Events\LoanGiven;
use Acme\TestLibrary\Loans\Events\LoanLeftOpen;
use Acme\TestLibrary\Loans\Events\LoanPauseChanged;
use Acme\TestLibrary\Loans\Events\LoanRequested;
use Acme\TestLibrary\Loans\Events\LoanReturned;
use Acme\TestLibrary\Loans\Events\LoanWithdrawn;
use Acme\TestLibrary\Loans\Exceptions\LoanRefused;
use Acme\TestLibrary\Loans\Resources\LoanResource;
use Acme\TestLibrary\Shelves\Models\Shelf;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\RootModel;
use App\Engine\Goals\Concerns\HasPriority;
use App\Engine\Goals\Contracts\ConditionalGoal;
use App\Engine\Goals\Contracts\Goal;
use App\Engine\Goals\Priority;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A loan.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $shelf_id
 * @property string $title
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_requested
 * @property int $holder_revision
 * @property int $priority
 * @property bool $is_woken
 * @property bool $is_nobody_noted
 * @property ClearableOption<string> $requester_actor_id
 * @property ClearableOption<string> $holder_actor_id
 * @property ClearableOption<string> $pause_reason
 * @property ClearableOption<string> $start_request_key
 * @property ClearableOption<string> $returned_at
 * @property ClearableOption<string> $left_by_actor_id
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> free()
 * @method static \App\Engine\Domains\ModelQuery<static> heldByAnyOf(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> mostPressingFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> unreturned()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notLeftBy(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> onShelves(list<string> $shelfIds)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> starting()
 *
 * @mixin \Eloquent
 */
#[Table('test_library_loans')]
#[ReloadSignal(LoanEvent::class)]
final class Loan extends RootModel implements AddressedRecord, ConditionalGoal, Goal, ListedRecord
{
    use BelongsToOneActor;
    use HasPriority;

    /**
     * The most characters of a pause reason.
     */
    private const int REASON_LIMIT = 200;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_requested' => 'boolean',
            'holder_revision' => 'integer',
            'priority' => 'integer',
            'is_woken' => 'boolean',
            'is_nobody_noted' => 'boolean',
            'requester_actor_id' => ClearableOption::class,
            'holder_actor_id' => ClearableOption::class,
            'pause_reason' => ClearableOption::class,
            'start_request_key' => ClearableOption::class,
            'returned_at' => ClearableOption::class,
            'left_by_actor_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates a loan of the actor.
     */
    public static function create(Actor $actor, CreateLoanData $data): self
    {
        $loan = new self();

        $loan->setActor($actor);
        $loan->fillFromData($data);
        $loan->save();
        $loan->raise(new LoanCreated($loan->id));

        return $loan;
    }

    // ----------[ Mutations ]----------

    /**
     * Asks for the book to be returned at the priority; asking again only changes the priority.
     */
    public function request(Actor $requester, int $priority): void
    {
        if ($priority < Priority::LOWEST || $priority > Priority::PRIORITY_MAX) {
            throw LoanRefused::priorityOutOfRange();
        }

        $this->is_requested = true;
        $this->requester_actor_id = new Some($requester->actorId());
        $this->priority = $priority;
        $this->returned_at->clear();
        $this->left_by_actor_id->clear();
        $this->save();
        $this->raise(new LoanRequested($this->id));
    }

    /**
     * Takes the request back; the loan leaves whoever had it and stays unreturned.
     */
    public function withdraw(): void
    {
        if (! $this->is_requested) {
            return;
        }

        $holderId = $this->holder_actor_id->map(strval(...));

        $this->is_requested = false;
        $this->release();
        $this->raise(new LoanWithdrawn($this->id, $holderId));
    }

    /**
     * Gives the return to the agent; giving it to whoever has it changes nothing.
     */
    public function give(string $actorId, bool $needsWake = true): void
    {
        if ($this->isHeldBy($actorId)) {
            return;
        }

        if (! $this->isNeeded()) {
            throw LoanRefused::notRequested();
        }

        if ($this->holder_actor_id->isDefined()) {
            throw LoanRefused::taken();
        }

        $this->holder_actor_id = new Some($actorId);
        $this->holder_revision++;
        $this->is_woken = false;
        $this->save();
        $this->raise(new LoanGiven($this->id, $actorId, $this->holder_revision, $needsWake));
    }

    /**
     * Gives the return to an agent that is being started, which keeps it until the start fails for good; whoever asks for
     * the start is its giver.
     */
    public function claim(string $actorId, string $requestKey, bool $needsWake): void
    {
        $this->start_request_key = new Some($requestKey);
        $this->give($actorId, $needsWake);
    }

    /**
     * Holds it like any other once the agent it waited for had its first turn.
     */
    public function beginStart(): void
    {
        $this->start_request_key->clear();
        $this->save();
    }

    /**
     * Frees it for another to take.
     */
    public function release(): void
    {
        $this->holder_actor_id->clear();
        $this->pause_reason->clear();
        $this->start_request_key->clear();
        $this->holder_revision++;
        $this->save();
    }

    /**
     * Notes that no agent qualifies for the return.
     */
    public function noteNobodyCanTake(): void
    {
        $this->is_nobody_noted = true;
        $this->save();
    }

    /**
     * Notes that its holder was woken because it left it open.
     */
    public function leaveOpen(): void
    {
        $this->is_woken = true;
        $this->save();
        $this->raise(new LoanLeftOpen($this->id, $this->holder_actor_id->get()));
    }

    /**
     * Frees it from a holder that did not do it, who is not offered it again until it is asked back anew.
     */
    public function takeBack(): void
    {
        $this->left_by_actor_id = new Some($this->holder_actor_id->get());
        $this->release();
    }

    /**
     * Notes that the book came back from whoever had the return.
     */
    public function returnBy(string $actorId): void
    {
        if (! $this->isHeldBy($actorId)) {
            throw LoanRefused::notHeld();
        }

        if ($this->returned_at->isDefined()) {
            return;
        }

        $this->returned_at = new Some(now()->toIso8601String());
        $this->is_requested = false;
        $this->save();
        $this->raise(new LoanReturned($this->id, $actorId));
    }

    /**
     * Pauses the work on it for the reason, or has it go on again without one.
     *
     * @param  Option<string>  $reason
     */
    public function pause(Option $reason): void
    {
        if ($this->pause_reason->isSameAs($reason)) {
            return;
        }

        $this->assertReasonFits($reason);

        $this->pause_reason = $reason;
        $this->save();
        $this->raise(new LoanPauseChanged($this->id, $this->holder_actor_id->map(strval(...))));
    }

    // ----------[ Relations ]----------

    /**
     * The shelf it was lent from.
     *
     * @return BelongsTo<Shelf, $this>
     */
    public function shelf(): BelongsTo
    {
        return $this->belongsTo(Shelf::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether somebody still wants the book back.
     */
    #[Override]
    public function isNeeded(): bool
    {
        return $this->is_requested;
    }

    /**
     * Whether the actor has the return.
     */
    public function isHeldBy(string $actorId): bool
    {
        return $this->holder_actor_id->isSameAs(new Some($actorId));
    }

    /**
     * Whether an agent was started for it at this request.
     */
    public function hasStartRequest(string $requestKey): bool
    {
        return $this->start_request_key->isSameAs(new Some($requestKey));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): LoanResource
    {
        return LoanResource::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return LoanListItemData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('test-library.loans', absolute: false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('test_library_loans.record.open_label');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a reason longer than a loan keeps.
     *
     * @param  Option<string>  $reason
     * @return void
     */
    private function assertReasonFits(Option $reason): void
    {
        foreach ($reason as $text) {
            if (mb_strlen($text) > self::REASON_LIMIT) {
                throw LoanRefused::reasonTooLong();
            }
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps those wanted back that nobody has.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function free(Builder $query): void
    {
        $query->where('is_requested', true)->whereNull('holder_actor_id');
    }

    /**
     * Keeps those the actor did not leave undone before.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notLeftBy(Builder $query, string $actorId): void
    {
        $query->where(
            static fn (Builder $group): Builder => $group->whereNull('left_by_actor_id')
                ->orWhere('left_by_actor_id', '!=', $actorId),
        );
    }

    /**
     * Keeps those an agent is still being started for.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function starting(Builder $query): void
    {
        $query->whereNotNull('start_request_key');
    }

    /**
     * Keeps those any of the actors has.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function heldByAnyOf(Builder $query, array $actorIds): void
    {
        $query->whereIn('holder_actor_id', $actorIds);
    }

    /**
     * Keeps those whose book is not back.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unreturned(Builder $query): void
    {
        $query->whereNull('returned_at');
    }

    /**
     * Orders them by priority, the earlier one first on a tie.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function mostPressingFirst(Builder $query): void
    {
        $query->orderByDesc('priority')->orderBy('id');
    }

    /**
     * Orders them from the most recently created first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest('id');
    }

    /**
     * Selects those of the shelves, the oldest first.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $shelfIds
     */
    #[Scope]
    protected function onShelves(Builder $query, array $shelfIds): void
    {
        $query->whereIn('shelf_id', $shelfIds)->oldest('id');
    }
}
