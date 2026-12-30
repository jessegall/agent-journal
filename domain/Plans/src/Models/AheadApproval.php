<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Records\RecordReference;
use Domain\Plans\Resources\AheadApprovalResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * The yes a user gives, about one record, to a plan that is not written yet.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $subject_type
 * @property string $subject_id
 * @property ClearableOption<string> $plan_id
 * @property Carbon|null $withdrawn_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> about(\App\Engine\Records\RecordReference $subject)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notWithdrawn()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unused()
 *
 * @mixin \Eloquent
 */
#[Table('plan_approvals')]
final class AheadApproval extends DomainModel
{
    use BelongsToOneActor;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'plan_id' => ClearableOption::class,
            'withdrawn_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The open yes of the user about the record, a new one when none is open.
     */
    public static function give(Actor $user, RecordReference $subject): self
    {
        foreach (self::query()->forActor($user)->about($subject)->unused()->notWithdrawn()->get() as $open) {
            return $open;
        }

        $approval = new self();

        $approval->setActor($user);

        $approval->subject_type = $subject->type;
        $approval->subject_id = $subject->id;

        $approval->save();

        return $approval;
    }

    // ----------[ Mutations ]----------

    /**
     * Uses the yes for the plan in one write; false when another plan took it or it was taken back.
     */
    public function claimFor(string $planId): bool
    {
        $claimed = self::query()->whereKey($this->id)->unused()->notWithdrawn()->update(['plan_id' => $planId]);

        $this->refresh();

        return $claimed === 1;
    }

    /**
     * Takes the yes back.
     */
    public function withdraw(): void
    {
        $this->withdrawn_at ??= Carbon::now();

        $this->save();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the yes was taken back.
     */
    public function isWithdrawn(): bool
    {
        return $this->withdrawn_at !== null;
    }

    // ----------[ Getters ]----------

    /**
     * The record the yes is about.
     */
    public function subject(): RecordReference
    {
        return new RecordReference($this->subject_type, $this->subject_id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AheadApprovalResource
    {
        return AheadApprovalResource::from(['id' => $this->id]);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the yeses about the record.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $subject
     */
    #[Scope]
    protected function about(Builder $query, RecordReference $subject): void
    {
        $query->where('subject_type', $subject->type)->where('subject_id', $subject->id);
    }

    /**
     * Keeps the yeses no plan was written with.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unused(Builder $query): void
    {
        $query->whereNull('plan_id');
    }

    /**
     * Keeps the yeses that were not taken back.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notWithdrawn(Builder $query): void
    {
        $query->whereNull('withdrawn_at');
    }
}
