<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Events\TurnDispatchClaimed;
use App\Deprecated\Sessions\Events\TurnDispatchFinished;
use App\Deprecated\Sessions\Events\TurnDispatchPostponed;
use App\Deprecated\Sessions\Models\Concerns\Api\TurnDispatchRelationApi;
use App\Deprecated\Sessions\Resources\TurnDispatchResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use App\Deprecated\Sessions\Models\SessionTurn;

/**
 * A turn waiting for the dispatcher to start it, under its request's id: its request, when it is next due, and the
 * claim of the dispatcher that holds it until then. A started or closed request keeps its row with no due time, so the
 * same request never starts twice. A row the queue left behind carries no request: its turn is already reserved.
 *
 * @property string $id
 * @property TurnRequest|null $request
 * @property CarbonImmutable|null $due_at
 * @property string|null $claim
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read SessionTurn|null $turn
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('turn_dispatches')]
final class TurnDispatch extends JournalModel implements RootModel
{
    use Linkable;
    use TurnDispatchRelationApi;

    /**
     * How long a claim holds a dispatch before the dispatcher may take it again: longer than any start, image builds
     * included, so a second take only meets a child still starting it under the request's lock.
     */
    private const int CLAIM_SECONDS = 600;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request' => TurnRequest::class,
            'due_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Asks the dispatcher to start the request's turn now. The caller has asked that the request has no dispatch yet.
     */
    public static function create(TurnRequest $request): void
    {
        $dispatch = new self();
        $dispatch->id = $request->id;
        $dispatch->request = $request;
        $dispatch->due_at = CarbonImmutable::now();
        $dispatch->saveAndAssert();
    }

    // ----------[ Mutations ]----------

    /**
     * The dispatcher takes the dispatch under a new claim, which holds it until the claim runs out.
     */
    public function claim(): void
    {
        $this->claim = (string) Str::uuid();
        $this->due_at = CarbonImmutable::now()->addSeconds(self::CLAIM_SECONDS);
        $this->saveAndAssert();
        $this->raise(new TurnDispatchClaimed($this->id));
    }

    /**
     * The dispatch waits until the moment, such as while the session's live turn goes on, and is taken again then.
     */
    public function waitUntil(CarbonImmutable $moment): void
    {
        $this->claim = null;
        $this->due_at = $moment;
        $this->saveAndAssert();
        $this->raise(new TurnDispatchPostponed($this->id));
    }

    /**
     * The turn started or will never start: the dispatch is done and drops its prompt.
     */
    public function finish(): void
    {
        $this->claim = null;
        $this->due_at = null;
        $this->request = null;
        $this->saveAndAssert();
        $this->raise(new TurnDispatchFinished($this->id));
    }

    // ----------[ Getters ]----------

    public function asResource(): TurnDispatchResource
    {
        return TurnDispatchResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    /**
     * The turn the dispatch's request reserved, which shares the request's id; none before it is reserved.
     *
     * @return HasOne<SessionTurn, $this>
     */
    public function turn(): HasOne
    {
        return $this->hasOne(SessionTurn::class, 'id', 'id');
    }

    // ----------[ Scopes ]----------

    /**
     * The dispatches due, longest due first, so the first is the one the dispatcher claims next.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function nextDue(Builder $query): void
    {
        $query->due()->oldestDueFirst();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function due(Builder $query): void
    {
        $query->where('due_at', '<=', CarbonImmutable::now());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestDueFirst(Builder $query): void
    {
        $query->orderBy('due_at')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function heldBy(Builder $query, string $claim): void
    {
        $query->where('claim', $claim);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function claimed(Builder $query): void
    {
        $query->whereNotNull('claim');
    }

    /**
     * The dispatches a claim still holds, at most the most a dispatcher holds at once.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function claimedBatch(Builder $query, int $limit): void
    {
        $query->claimed()->limit($limit);
    }
}
