<?php

declare(strict_types=1);

namespace Domain\Sequences\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\ActorScope;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\BelongsToOneActor;
use App\Deprecated\Models\Support\Concerns\HasNumber;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\Contracts\AuthoredModel;
use App\Deprecated\Records\Contracts\Numbered;
use App\Deprecated\Records\Models\NumberGroup;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\States\Data\StackTarget;
use Carbon\CarbonImmutable;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Data\SequenceStepScriptPair;
use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Events\SequenceEnded;
use Domain\Sequences\Events\SequenceStarted;
use Domain\Sequences\Events\SequenceStepEnded;
use Domain\Sequences\Events\SequenceStepReached;
use Domain\Sequences\Exceptions\SequenceRunInvalid;
use Domain\Sequences\Resources\SequenceRunResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PhpOption\Option;
use Spatie\LaravelData\DataCollection;

/**
 * @property string $id
 * @property string $number_group_id
 * @property int $number
 * @property string|null $sequence_id
 * @property string $name
 * @property list<string> $steps
 * @property int $current_step
 * @property SequenceRunStatus $status
 * @property string|null $actor_type
 * @property string|null $actor_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property DataCollection<int, SequenceStepScriptPair> $step_scripts
 * @property-read Option<SequenceStepScriptPair> $current_step_scripts
 * @property-read NumberGroup $numberGroup
 * @property-read RecordMetadata $record_metadata
 * @property-read Sequence|null $sequence
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SequenceRun extends JournalModel implements AuthoredModel, Numbered, RootModel
{
    use BelongsToOneActor;
    use HasNumber;
    use Linkable;

    /**
     * The most actors the runs list offers to choose from.
     */
    public const int FOLLOWER_LIMIT = 200;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'current_step' => 1,
        'status' => 'running',
        'step_scripts' => '[]',
    ];

    /**
     * @return array<string, string>
     *
     * @column steps list<string>
     */
    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'step_scripts' => DataCollection::class.':'.SequenceStepScriptPair::class,
            'current_step' => 'integer',
            'status' => SequenceRunStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A run of the named steps, not started yet.
     *
     * @param  array<array-key, mixed>  $steps
     */
    public static function create(string $name, array $steps): self
    {
        self::assertInstructions($steps);

        $run = new self();
        $run->name = $name;
        $run->steps = $steps;
        $run->save();

        return $run;
    }

    public static function createForDefinition(Sequence $sequence): self
    {
        $run = new self();
        $run->copyDefinition($sequence);
        $run->saveAndAssert();

        return $run;
    }

    private function copyDefinition(Sequence $sequence): void
    {
        $steps = array_map(
            fn (SequenceStepData $step) => "{$step->title}\nRuns when: {$step->runsWhen}\nDone when: {$step->doneWhen}",
            $sequence->stepList(),
        );

        self::assertInstructions($steps);

        $this->sequence_id = $sequence->id;
        $this->name = $sequence->name;
        $this->steps = $steps;
        $this->step_scripts = $sequence->step_scripts;
    }

    // ----------[ Mutations ]----------

    /**
     * The sequence starts at its first step, followed by the actor given in the session given.
     */
    public function startFor(ActorReference $follower, string $sessionId): void
    {
        self::resolveStepAt($this->steps, 1);
        $this->current_step = 1;
        $this->status = SequenceRunStatus::Running;
        $this->belongTo($follower);
        $this->saveAndAssert();
        $this->raise(new SequenceStarted($this->id, new StackTarget($follower->id, $sessionId)));
        $this->raise(new SequenceStepReached($this->id, $this->owningActor(), $this->current_step));
    }

    /**
     * Moves to the next step, and finishes the run after its last step.
     */
    public function advance(): void
    {
        $ended = $this->stepNumber();
        $isLast = $this->advancePosition($ended);

        $follower = $this->owningActor();
        $this->raise(new SequenceStepEnded($this->id, $follower, $ended));

        if ($isLast) {
            $this->raise(new SequenceEnded($this->id, $follower, $this->status));
        } else {
            $this->raise(new SequenceStepReached($this->id, $follower, $ended + 1));
        }
    }

    /**
     * The sequence run is cancelled before its last step.
     */
    public function cancel(): void
    {
        $this->currentStep();
        $this->status = SequenceRunStatus::Cancelled;
        $this->saveAndAssert();
        $this->raise(new SequenceEnded($this->id, $this->owningActor(), $this->status));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SequenceRunResource
    {
        return SequenceRunResource::from($this);
    }

    public function currentStep(): string
    {
        return self::resolveStepAt($this->steps, $this->current_step);
    }

    // ----------[ Accessors ]----------

    /**
     * The scripts of the step the run is on, none when the step has no scripts.
     *
     * @return Attribute<Option<SequenceStepScriptPair>, never>
     */
    protected function currentStepScripts(): Attribute
    {
        return Accessor::get(fn () => Option::fromValue($this->step_scripts[$this->current_step - 1] ?? null));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Sequence, $this>
     */
    public function sequence(): BelongsTo
    {
        return $this->belongsTo(Sequence::class);
    }

    // ----------[ Asserts ]----------

    /**
     * @param  array<array-key, mixed>  $steps
     *
     * @phpstan-assert non-empty-list<string> $steps
     */
    private static function assertInstructions(array $steps): void
    {
        if (! self::hasInstructions($steps)) {
            throw SequenceRunInvalid::steps();
        }
    }

    /** @param array<array-key, mixed> $steps */
    private static function assertStepExists(array $steps, int $position): void
    {
        if (! self::hasStepAt($steps, $position)) {
            throw SequenceRunInvalid::step($position);
        }
    }

    /** @phpstan-assert string $instruction */
    private static function assertInstruction(mixed $instruction, int $position): void
    {
        if (! self::isInstruction($instruction)) {
            throw SequenceRunInvalid::step($position);
        }
    }

    // ----------[ Internals ]----------

    private function advancePosition(int $ended): bool
    {
        if ($this->isLastStep($ended)) {
            $this->finish();

            return true;
        }

        $this->moveTo($ended + 1);

        return false;
    }

    private function stepNumber(): int
    {
        $this->currentStep();

        return $this->current_step;
    }

    private function finish(): void
    {
        $this->status = SequenceRunStatus::Finished;
        $this->saveAndAssert();
    }

    private function moveTo(int $next): void
    {
        self::resolveStepAt($this->steps, $next);
        $this->current_step = $next;
        $this->saveAndAssert();
    }

    /**
     * @param  array<array-key, mixed>  $steps
     *
     * @phpstan-assert-if-true non-empty-list<string> $steps
     */
    private static function hasInstructions(array $steps): bool
    {
        return $steps !== [] && array_is_list($steps) && array_all($steps, self::isInstruction(...));
    }

    /** @phpstan-assert-if-true string $instruction */
    private static function isInstruction(mixed $instruction): bool
    {
        return is_string($instruction) && trim($instruction) !== '';
    }

    // ----------[ Queries ]----------

    /**
     * @param  array<array-key, mixed>  $steps
     *
     * @throws SequenceRunInvalid
     */
    public static function resolveStepAt(array $steps, int $position): string
    {
        self::assertStepExists($steps, $position);
        $instruction = $steps[$position - 1];
        self::assertInstruction($instruction, $position);

        return $instruction;
    }

    // ----------[ Scopes ]----------

    /** @param Builder<self> $query */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function followedBy(Builder $query, ActorReference $actor): void
    {
        $query->where($query->qualifyColumn('actor_type'), $actor->type)
            ->where($query->qualifyColumn('actor_id'), $actor->id);
    }

    /**
     * The runs the actor follows and those no actor follows yet, whoever is signed in.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function followedByOrUnassigned(Builder $query, ActorReference $actor): void
    {
        $query->withoutGlobalScope(ActorScope::class)->where(static fn (Builder $runs) => $runs
            ->whereNull($runs->qualifyColumn('actor_id'))
            ->orWhere->followedBy($actor));
    }

    /**
     * One row for each actor that follows a run, holding only who the actor is.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onePerFollower(Builder $query): void
    {
        $query->whereNotNull('actor_id')->select(['actor_type', 'actor_id'])->groupBy('actor_type', 'actor_id');
    }

    /**
     * The number group the record belongs to.
     *
     * @return BelongsTo<NumberGroup, $this>
     */
    public function numberGroup(): BelongsTo
    {
        return $this->belongsTo(NumberGroup::class, 'number_group_id');
    }

    /** @param array<array-key, mixed> $steps */
    private static function hasStepAt(array $steps, int $position): bool
    {
        return array_is_list($steps) && $position >= 1 && $position <= count($steps);
    }

    private function isLastStep(int $position): bool
    {
        return $position === count($this->steps);
    }
}
