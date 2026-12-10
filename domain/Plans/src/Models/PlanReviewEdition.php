<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Events\PlanReviewEditionApproved;
use Domain\Plans\Events\PlanReviewEditionCancelled;
use Domain\Plans\Events\PlanReviewEditionChangesRequested;
use Domain\Plans\Events\PlanReviewEditionOutdated;
use Domain\Plans\Exceptions\PlanReviewRefused;
use Domain\Plans\Resources\PlanReviewEditionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $plan_id
 * @property int $number
 * @property string $requested_by_type
 * @property string $requested_by_id
 * @property int $plan_revision
 * @property PlanReviewStatus $status
 * @property string|null $decided_by_type
 * @property string|null $decided_by_id
 * @property CarbonImmutable|null $decided_at
 * @property string|null $decision_reason
 * @property string|null $decision_request_key
 * @property bool $is_historical
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Plan $plan
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class PlanReviewEdition extends JournalModel
{
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'plan_revision' => 'integer',
            'status' => PlanReviewStatus::class,
            'decided_at' => 'datetime',
            'is_historical' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The plan's next review, asked for by the actor, at the plan's revision as it is now.
     */
    public static function create(Plan $plan, ActorReference $actor): self
    {
        $number = (int) $plan->reviewEditions()->max('number') + 1;
        $planReviewEdition = new self();
        $planReviewEdition->setRequest($plan, $actor, $number);
        $planReviewEdition->saveAndAssert();

        return $planReviewEdition;
    }

    // ----------[ Mutations ]----------

    /**
     * The edition is cancelled by the actor before any decision.
     */
    public function cancelEdition(ActorReference $actor): void
    {
        $this->status = PlanReviewStatus::Cancelled;
        $this->decided_by_type = $actor->type;
        $this->decided_by_id = $actor->id;
        $this->decided_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new PlanReviewEditionCancelled($this->plan_id, $this->id));
    }

    /**
     * Approves the review for the actor under the decision's request key; its decider and time are the receipt.
     */
    public function approve(ActorReference $actor, string $requestKey): void
    {
        $this->decide(PlanReviewStatus::Approved, $actor, $requestKey);
        $this->raise(new PlanReviewEditionApproved($this->plan_id, $this->id));
    }

    /**
     * Sends the edition back with the changes the actor asks for.
     */
    public function requestChanges(ActorReference $actor, string $requestKey, string $reason): void
    {
        $this->decide(PlanReviewStatus::ChangesRequested, $actor, $requestKey, $reason);
        $this->raise(new PlanReviewEditionChangesRequested($this->plan_id, $this->id));
    }

    /**
     * The plan changed after this approval: the approval stays recorded but no longer matches the plan.
     */
    public function markHistorical(): void
    {
        $this->is_historical = true;
        $this->saveAndAssert();
        $this->raise(new PlanReviewEditionOutdated($this->plan_id, $this->id));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): PlanReviewEditionResource
    {
        return PlanReviewEditionResource::from($this);
    }

    // ----------[ Asserts ]----------

    public function assertRequestedFor(Plan $plan): void
    {
        if ($this->status !== PlanReviewStatus::Requested) {
            throw PlanReviewRefused::alreadyDecided($plan->number, $this->number, $this->status->value);
        }
    }

    // ----------[ Internals ]----------

    private function decide(
        PlanReviewStatus $status,
        ActorReference $actor,
        string $requestKey,
        string|null $reason = null,
    ): void {
        $this->status = $status;
        $this->decided_by_type = $actor->type;
        $this->decided_by_id = $actor->id;
        $this->decided_at = CarbonImmutable::now();
        $this->decision_request_key = $requestKey;
        $this->decision_reason = $reason;
        $this->save();
    }

    private function setRequest(Plan $plan, ActorReference $actor, int $number): void
    {
        $this->plan_id = $plan->id;
        $this->number = $number;
        $this->requested_by_type = $actor->type;
        $this->requested_by_id = $actor->id;
        $this->plan_revision = $plan->revision;
        $this->status = PlanReviewStatus::Requested;
    }

    // ----------[ Scopes ]----------

    /**
     * The plan's editions.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofPlan(Builder $query, string $planId): void
    {
        $query->where('plan_id', $planId);
    }

    /**
     * The editions in that state.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inState(Builder $query, PlanReviewStatus $status): void
    {
        $query->where('status', $status);
    }

    /**
     * The edition of that number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function numbered(Builder $query, int $number): void
    {
        $query->where('number', $number);
    }

    /**
     * The editions not made historical.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->where('is_historical', false);
    }

    /**
     * The editions newest number first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * The plan the record belongs to.
     *
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }
}
