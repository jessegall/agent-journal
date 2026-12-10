<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\BelongsToOneActor;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Plans\Data\PlanGraphUndo;
use Domain\Plans\Resources\PlanGraphChangeResource;
use Domain\Tasks\Data\TaskGraphSuggestion;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PhpOption\Option;

/**
 * What one actor is changing in a plan's waits: the suggestion they may apply, or the undo of the one they applied,
 * kept for fifteen minutes.
 *
 * @property string $id
 * @property string $plan_id
 * @property string $actor_type
 * @property string $actor_id
 * @property TaskGraphSuggestion|null $suggestion
 * @property PlanGraphUndo|null $undo
 * @property CarbonImmutable $expires_at
 * @property-read Plan $plan
 * @property-read RecordMetadata $record_metadata
 * @property-read Option<TaskGraphSuggestion> $usable_suggestion
 * @property-read Option<PlanGraphUndo> $usable_undo
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class PlanGraphChange extends JournalModel
{
    use BelongsToOneActor;
    use Linkable;

    /**
     * How long a suggestion or an undo stays usable.
     */
    public const int KEPT_SECONDS = 900;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'suggestion' => TaskGraphSuggestion::class,
            'undo' => PlanGraphUndo::class,
            'expires_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The actor's change of the plan, starting with a suggestion.
     */
    public static function create(Plan $plan, ActorReference $actor, TaskGraphSuggestion $suggestion): self
    {
        $change = new self();
        $change->plan_id = $plan->id;
        $change->belongTo($actor);
        $change->keepSuggestion($suggestion);

        return $change;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps a new suggestion in place of what the actor had.
     */
    public function keepSuggestion(TaskGraphSuggestion $suggestion): void
    {
        $this->suggestion = $suggestion;
        $this->undo = null;
        $this->expires_at = CarbonImmutable::now()->addSeconds(self::KEPT_SECONDS);
        $this->saveAndAssert();
    }

    /**
     * Keeps the undo of the applied suggestion, which is used up.
     */
    public function keepUndo(PlanGraphUndo $undo): void
    {
        $this->suggestion = null;
        $this->undo = $undo;
        $this->expires_at = CarbonImmutable::now()->addSeconds(self::KEPT_SECONDS);
        $this->saveAndAssert();
    }

    /**
     * Drops the undo once it was applied.
     */
    public function forgetUndo(): void
    {
        $this->undo = null;
        $this->saveAndAssert();
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): PlanGraphChangeResource
    {
        return PlanGraphChangeResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The suggestion while it is still usable.
     *
     * @return Attribute<Option<TaskGraphSuggestion>, never>
     */
    protected function usableSuggestion(): Attribute
    {
        return Accessor::get(fn () => Option::fromValue($this->suggestion)->filterNot($this->hasExpired(...)));
    }

    /**
     * The undo while it is still usable.
     *
     * @return Attribute<Option<PlanGraphUndo>, never>
     */
    protected function usableUndo(): Attribute
    {
        return Accessor::get(fn () => Option::fromValue($this->undo)->filterNot($this->hasExpired(...)));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    // ----------[ Internals ]----------

    private function hasExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
