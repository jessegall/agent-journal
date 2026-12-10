<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use Domain\Scripts\Models\Concerns\Api\ScriptRunRelationApi;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\BelongsToOneActor;
use App\Deprecated\Models\Support\Casts\StringValueCast;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\HasActorColumns;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\States\Dtos\WorkReference;
use App\Deprecated\States\Engine\Dtos\StepOutcome;
use Carbon\CarbonImmutable;
use Domain\Scripts\Enums\ScriptRunStatus;
use Domain\Scripts\Events\ScriptRunFinished;
use Domain\Scripts\Events\ScriptRunStarted;
use Domain\Scripts\Events\ScriptRunSuspended;
use Domain\Scripts\Resources\ScriptRunResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Domain\Scripts\Models\ScriptStep;

/**
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $work
 * @property StartProfileKey $profile_key
 * @property int $profile_revision
 * @property string $definition_digest
 * @property string $trigger_reference
 * @property ScriptRunStatus $status
 * @property int $cursor
 * @property int|null $generation
 * @property int $unchanged_returns
 * @property string|null $message
 * @property int $sequence
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, ScriptStep> $results
 * @property-read int|null $results_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('script_runs')]
final class ScriptRun extends JournalModel implements RootModel
{
    use ScriptRunRelationApi;
    use BelongsToOneActor;
    use HasActorColumns;
    use Linkable;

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
            'status' => ScriptRunStatus::class,
            'cursor' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new run of the actor on the work at the sequence given. The caller has asked that the trigger continues no run.
     */
    public static function create(
        ActorReference $actor,
        WorkReference $work,
        StartProfileKey $profileKey,
        int $revision,
        string $definitionDigest,
        string $reference,
        int $sequence,
    ): self {
        $run = new self();
        $run->setOpening($work, $profileKey, $revision, $definitionDigest, $reference);
        $run->sequence = $sequence;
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
        $this->raise(new ScriptRunStarted($this->id, $generation));
    }

    /**
     * Suspends the run on a line until the step it waits on has its outcome: the next call of the same stop replays the
     * recorded steps and takes the rest.
     */
    public function suspendOn(int $line): void
    {
        $this->cursor = $line;
        $this->status = ScriptRunStatus::Suspended;
        $this->saveAndAssert();
        $this->raise(new ScriptRunSuspended($this->id, $line));
    }

    /**
     * Ends the run in a finished state with what it told the actor and how many unchanged returns led to it.
     */
    public function finish(ScriptRunStatus $status, string $message, int $unchangedReturns): void
    {
        $this->status = $status;
        $this->message = $message;
        $this->unchanged_returns = $unchangedReturns;
        $this->saveAndAssert();
        $this->raise(new ScriptRunFinished($this->id, $status));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the step's result is already recorded, so a repeated report records nothing.
     */
    public function hasRecordedStep(string $reference): bool
    {
        return $this->results()->forStep($reference)->exists();
    }

    // ----------[ Getters ]----------

    /**
     * The run before this one when the workspace has not changed since it; none after a change or before any run.
     *
     * @return Option<self>
     */
    public function unchangedPrevious(): Option
    {
        return $this->previous()->filter(fn (self $previous) => $previous->generation === $this->generation);
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ScriptRunResource
    {
        return ScriptRunResource::from($this);
    }

    /**
     * The actor's last run on this work that ended before this one began.
     *
     * @return Option<self>
     */
    public function previous(): Option
    {
        $scriptRun = self::query()->acrossActors()
            ->ofSameRunnerAndWorkAs($this)
            ->beforeInSequence($this->sequence)
            ->finished()
            ->newestSequenceFirst()
            ->first();

        return Option::fromValue($scriptRun);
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
     * @return HasMany<ScriptStep, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(ScriptStep::class);
    }

    // ----------[ Internals ]----------

    private function recordedResult(string $reference): ScriptStep|null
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
        $this->status = ScriptRunStatus::Running;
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
    #[Scope, ResolverNarrowing]
    protected function ofWork(Builder $query, string $work): void
    {
        $query->where('work', $work);
    }

    /**
     * The run its trigger started under that reference.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function underTrigger(Builder $query, string $reference): void
    {
        $query->where('trigger_reference', $reference);
    }

    /**
     * The runs still going.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function unfinished(Builder $query): void
    {
        $query->whereIn('status', ScriptRunStatus::unfinished());
    }

    /**
     * The runs that ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function finished(Builder $query): void
    {
        $query->whereNotIn('status', ScriptRunStatus::unfinished());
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
    #[Scope, ResolverNarrowing]
    protected function newestSequenceFirst(Builder $query): void
    {
        $query->orderByDesc('sequence');
    }
}
