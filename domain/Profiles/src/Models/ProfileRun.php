<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Sessions\Support\StartProfileKey;
use App\States\Dtos\WorkReference;
use App\States\Engine\Dtos\StepOutcome;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\HasActorColumns;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Profiles\Enums\ProfileRunStatus;
use Domain\Profiles\Events\ProfileRunFinished;
use Domain\Profiles\Events\ProfileRunStarted;
use Domain\Profiles\Events\ProfileRunSuspended;
use Domain\Profiles\Models\Concerns\Api\ProfileRunRelationApi;
use Domain\Profiles\Resources\ProfileRunResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $work
 * @property StartProfileKey $profile_key
 * @property int $profile_revision
 * @property string $definition_digest
 * @property string $trigger_reference
 * @property ProfileRunStatus $status
 * @property int $cursor
 * @property int|null $generation
 * @property int $unchanged_returns
 * @property string|null $message
 * @property int $sequence
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, ProfileStepResult> $results
 * @property-read int|null $results_count
 *
 * @mixin \Eloquent
 */
#[Table('profile_runs')]
final class ProfileRun extends JournalModel implements RootModel
{
    use BelongsToOneActor;
    use HasActorColumns;
    use Linkable;
    use ProfileRunRelationApi;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'profile_key' => StringValueCast::class.':'.StartProfileKey::class,
            'profile_revision' => 'integer',
            'generation' => 'integer',
            'unchanged_returns' => 'integer',
            'sequence' => 'integer',
            'status' => ProfileRunStatus::class,
            'cursor' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The run a trigger is answered by: the run it started, else the actor's unfinished run on this work, which
     * the new trigger continues (there is never more than one), else a new run, numbered after the others.
     */
    public static function create(
        ActorReference $actor,
        WorkReference $work,
        StartProfileKey $profileKey,
        int $revision,
        string $definitionDigest,
        string $reference,
    ): self {
        $runs = self::query()->acrossActors()->ownedBy($actor)->ofWork($work->key);

        $run = (clone $runs)->underTrigger($reference)->first() ?? (clone $runs)->unfinished()->first();

        if ($run !== null) {
            return $run;
        }

        $run = new self();
        $run->prepareRun($runs, $work, $profileKey, $revision, $definitionDigest, $reference);
        $run->storeFor($actor);

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * Records the workspace generation the run starts on.
     */
    public function startOn(int $generation): void
    {
        $this->generation = $generation;
        $this->saveAndAssert();
        $this->raise(new ProfileRunStarted($this->id, $generation));
    }

    /**
     * Suspends the run on a line until the step it waits on has its outcome: the next call of the same stop replays the
     * recorded steps and takes the rest.
     */
    public function suspendOn(int $line): void
    {
        $this->cursor = $line;
        $this->status = ProfileRunStatus::Suspended;
        $this->saveAndAssert();
        $this->raise(new ProfileRunSuspended($this->id, $line));
    }

    /**
     * Ends the run in a finished state with what it told the actor and how many unchanged returns led to it.
     */
    public function finish(ProfileRunStatus $status, string $message, int $unchangedReturns): void
    {
        $this->status = $status;
        $this->message = $message;
        $this->unchanged_returns = $unchangedReturns;
        $this->saveAndAssert();
        $this->raise(new ProfileRunFinished($this->id, $status));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor's last run on this work before this one ended held, so the owner was told already.
     */
    public function followsHeldRun(): bool
    {
        return $this->previous()
            ->filter(fn (self $previous) => $previous->status === ProfileRunStatus::Held)
            ->isDefined();
    }

    /**
     * Whether the step's result is already recorded, so a repeated report records nothing.
     */
    public function hasRecordedStep(string $reference): bool
    {
        return $this->results()->forStep($reference)->exists();
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileRunResource
    {
        return ProfileRunResource::from($this);
    }

    /**
     * The actor's last run on this work that ended before this one began.
     *
     * @return Option<self>
     */
    public function previous(): Option
    {
        $profileRun = self::query()->acrossActors()
            ->ofSameRunnerAndWorkAs($this)
            ->beforeInSequence($this->sequence)
            ->finished()
            ->newestSequenceFirst()
            ->first();

        return Option::fromValue($profileRun);
    }

    /**
     * The outcome recorded for one of the run's steps.
     *
     * @return Option<StepOutcome>
     */
    public function outcomeOf(string $stepReference): Option
    {
        $result = $this->recordedResult($stepReference);

        if ($result === null) {
            return None::create();
        }

        return new Some($result->outcome);
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<ProfileStepResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(ProfileStepResult::class);
    }

    // ----------[ Internals ]----------

    /** @param Builder<self> $runs */
    private function prepareRun(
        Builder $runs,
        WorkReference $work,
        StartProfileKey $profileKey,
        int $revision,
        string $definitionDigest,
        string $reference,
    ): void {
        $this->setOpening($work, $profileKey, $revision, $definitionDigest, $reference);
        $this->sequence = (int) (clone $runs)->max('sequence') + 1;
    }

    private function recordedResult(string $reference): ProfileStepResult|null
    {
        return $this->results()->forStep($reference)->first();
    }

    private function setOpening(
        WorkReference $work,
        StartProfileKey $profileKey,
        int $revision,
        string $definitionDigest,
        string $reference,
    ): void {
        $this->work = $work->key;
        $this->profile_key = $profileKey;
        $this->profile_revision = $revision;
        $this->definition_digest = $definitionDigest;
        $this->trigger_reference = $reference;
        $this->status = ProfileRunStatus::Running;
        $this->unchanged_returns = 0;
    }

    private function storeFor(ActorReference $actor): void
    {
        $this->belongTo($actor);
        $this->save();
    }

    // ----------[ Scopes ]----------

    /**
     * The runs about the work.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofWork(Builder $query, string $work): void
    {
        $query->where('work', $work);
    }

    /**
     * The run its trigger started under that reference.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function underTrigger(Builder $query, string $reference): void
    {
        $query->where('trigger_reference', $reference);
    }

    /**
     * The runs still going.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unfinished(Builder $query): void
    {
        $query->whereIn('status', ProfileRunStatus::unfinished());
    }

    /**
     * The runs that ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function finished(Builder $query): void
    {
        $query->whereNotIn('status', ProfileRunStatus::unfinished());
    }

    /**
     * The runs of the run's actor about the run's work.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSameRunnerAndWorkAs(Builder $query, self $run): void
    {
        $query->where('actor_type', $run->actor_type)
            ->where('actor_id', $run->actor_id)
            ->where('work', $run->work);
    }

    /**
     * The runs before that sequence number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function beforeInSequence(Builder $query, int $sequence): void
    {
        $query->where('sequence', '<', $sequence);
    }

    /**
     * The runs newest sequence number first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestSequenceFirst(Builder $query): void
    {
        $query->orderByDesc('sequence');
    }

    /**
     * The rows with their results loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withResults(Builder $query): void
    {
        $query->with('results');
    }
}
