<?php

declare(strict_types=1);

namespace Domain\Automation\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Data\ChainData;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Data\SkippedTimesData;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Events\AutomationEvent;
use Domain\Automation\Events\AutomationRunStarted;
use Domain\Automation\Models\Concerns\Api\AutomationRunRelationApi;
use Domain\Automation\Resources\AutomationRunResource;
use Domain\Automation\Support\PlaceAccessRegistry;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One time an automation ran, or is about to: the occurrence it ran for, how it ended and what proves it. One that is
 * skipped stands for every time from its first to its last that did not run.
 *
 * @property string $id
 * @property string $automation_id
 * @property string $occurrence
 * @property int $version
 * @property RunStatus $status
 * @property CarbonImmutable $scheduled_at
 * @property ClearableOption<string> $receipt
 * @property ClearableOption<string> $reason
 * @property ClearableOption<string> $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $times
 * @property ClearableOption<string> $scheduled_until
 * @property RunCause $cause
 * @property ClearableOption<string> $action_key
 * @property ClearableOption<ChainData> $chain
 * @property ClearableOption<string> $source_place
 * @property ClearableOption<string> $destination_place
 * @property ClearableOption<string> $event_subject
 * @property ClearableOption<string> $check_output
 * @property-read Automation $automation
 *
 * @method static \App\Engine\Domains\ModelQuery<static> ended()
 * @method static \App\Engine\Domains\ModelQuery<static> failed()
 * @method static \App\Engine\Domains\ModelQuery<static> forOccurrence(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> historiesOver(int $kept)
 * @method static \App\Engine\Domains\ModelQuery<static> lastWorkOf(list<string> $automationIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOf(string $automationId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingSince(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> withAutomation()
 * @method static \App\Engine\Domains\ModelQuery<static> withReceipt(string $receipt)
 *
 * @mixin \Eloquent
 */
#[Table('automation_runs')]
#[ReloadSignal(AutomationEvent::class)]
final class AutomationRun extends RootModel
{
    use AutomationRunRelationApi;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => RunStatus::Waiting,
        'times' => 1,
        'cause' => RunCause::Time,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = ['source_place', 'destination_place', 'chain', 'event_subject', 'check_output'];

    /**
     * {@inheritDoc}
     *
     * @column receipt \App\Engine\Options\ClearableOption<string>
     * @column reason \App\Engine\Options\ClearableOption<string>
     * @column finished_at \App\Engine\Options\ClearableOption<string>
     * @column chain \App\Engine\Options\ClearableOption<\App\Engine\Bus\Data\ChainData>
     * @column scheduled_until \App\Engine\Options\ClearableOption<string>
     * @column action_key \App\Engine\Options\ClearableOption<string>
     * @column event_subject \App\Engine\Options\ClearableOption<string>
     * @column check_output \App\Engine\Options\ClearableOption<string>
     * @column source_place \App\Engine\Options\ClearableOption<string>
     * @column destination_place \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'scheduled_at' => 'immutable_datetime',
            'status' => RunStatus::class,
            'receipt' => ClearableOption::class,
            'reason' => ClearableOption::class,
            'finished_at' => ClearableOption::class,
            'chain' => ClearableOption::asCast(ChainData::class),
            'times' => 'integer',
            'scheduled_until' => ClearableOption::class,
            'cause' => RunCause::class,
            'action_key' => ClearableOption::class,
            'event_subject' => ClearableOption::class,
            'check_output' => ClearableOption::class,
            'source_place' => ClearableOption::class,
            'destination_place' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its automation, as the one run it has for the occurrence.
     */
    public static function create(Automation $automation, OccurrenceData $occurrence): self
    {
        $run = self::forAutomation($automation);

        $run->occurrence = $occurrence->key;
        $run->scheduled_at = $occurrence->scheduledAt;
        $run->version = $occurrence->version;
        $run->cause = $occurrence->cause;
        $run->chain = $occurrence->chain;
        $run->action_key = $automation->action->key;
        $run->event_subject = $occurrence->subject;
        $run->check_output = $occurrence->checkOutput;

        $run->save();

        return $run;
    }

    /**
     * Made only by its automation, for a chain that ended before its work, with the reason.
     */
    public static function stop(Automation $automation, OccurrenceData $end, FailureData $reason): self
    {
        $run = self::create($automation, $end);

        $run->fillFromData($reason);

        $run->endAs(RunStatus::Stopped);

        return $run;
    }

    /**
     * Records the words an automation could not admit because its limit still held.
     */
    public static function skipOccurrence(Automation $automation, OccurrenceData $occurrence): self
    {
        $run = self::create($automation, $occurrence);

        $run->reason = __('automation.run.word_limit');

        $run->endAs(RunStatus::Skipped);

        return $run;
    }

    /**
     * Made only by its automation, for the times it did not run for.
     */
    public static function skip(Automation $automation, SkippedTimesData $skipped): self
    {
        $run = self::forAutomation($automation);

        $run->fillFromData($skipped);

        $run->occurrence = "skipped:{$automation->version}:{$skipped->scheduledAt->toIso8601ZuluString()}";
        $run->version = $automation->version;
        $run->reason = __('automation.run.missed_time');

        $run->endAs(RunStatus::Skipped);

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * Publishes that the run is waiting to do its work.
     */
    public function raiseStarted(Automation $automation): void
    {
        $this->raise(new AutomationRunStarted($automation->id, $automation->place, $this->id));
    }

    /**
     * Ends the run with the receipt of its work.
     */
    public function succeed(OutcomeData $outcome): void
    {
        $this->fillFromData($outcome);

        $this->endAs(RunStatus::Succeeded);
    }

    /**
     * Ends the run as failed.
     */
    public function fail(FailureData $failure): void
    {
        $this->fillFromData($failure);

        $this->endAs(RunStatus::Failed);
    }

    /**
     * Ends the run without its work.
     */
    public function cancel(): void
    {
        $this->reason = __('automation.run.changed');

        $this->endAs(RunStatus::Cancelled);
    }

    /**
     * Has a run that failed wait for its work again, for the version its automation has now.
     */
    public function waitAgain(int $version): void
    {
        $this->status = RunStatus::Waiting;
        $this->version = $version;

        $this->reason->clear();
        $this->finished_at->clear();

        $this->save();
    }

    // ----------[ Relations ]----------

    /**
     * The automation that ran.
     *
     * @return BelongsTo<Automation, $this>
     */
    public function automation(): BelongsTo
    {
        return $this->belongsTo(Automation::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the viewer may see the additional places involved in this run.
     */
    public function reachIsReadableBy(Actor $viewer, PlaceAccessRegistry $places): bool
    {
        return $places->mayReadAll($viewer, $this->involvedPlaces());
    }

    // ----------[ Getters ]----------

    /**
     * The places the run reaches besides the home of its automation.
     *
     * @return list<RecordReference>
     */
    public function involvedPlaces(): array
    {
        return array_map(RecordReference::fromText(...), [...$this->source_place, ...$this->destination_place]);
    }

    /**
     * What the work of the run follows from: the chain that led to it with its automation, or a new one.
     */
    public function chainOfWork(): ChainData
    {
        $step = RecordReference::to(Automation::class, $this->automation_id)->toText();

        return $this->chain
            ->map(static fn (ChainData $cause): ChainData => $cause->followedBy($step))
            ->getOrCall(fn (): ChainData => ChainData::startedBy($this->id, $step));
    }

    /**
     * When it went off, if that was more than a minute after its time; none for times that were skipped.
     *
     * @return Option<Carbon>
     */
    public function lateStart(): Option
    {
        return Option::when($this->isLate(), $this->created_at);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AutomationRunResource
    {
        return AutomationRunResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * A run with the places the definition reached at the time.
     */
    private static function forAutomation(Automation $automation): self
    {
        $run = new self();

        $run->setAutomation($automation);

        $run->source_place = $automation->said_place;
        $run->destination_place = $automation->destination;

        return $run;
    }

    /**
     * Whether the run started more than a minute after its time.
     */
    private function isLate(): bool
    {
        return $this->status->isNot(RunStatus::Skipped)
            && $this->created_at->isAfter($this->scheduled_at->addMinute());
    }

    /**
     * Saves how and when the run ended.
     */
    private function endAs(RunStatus $status): void
    {
        $this->status = $status;
        $this->finished_at = now();

        $this->save();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the runs that wait for their work.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', RunStatus::Waiting);
    }

    /**
     * Keeps the runs that do not wait for their work any more.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ended(Builder $query): void
    {
        $query->whereNot('status', RunStatus::Waiting);
    }

    /**
     * Keeps of each automation the last run that did its work or failed.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $automationIds
     */
    #[Scope]
    protected function lastWorkOf(Builder $query, array $automationIds): void
    {
        $query->selectRaw('distinct on (automation_id) automation_runs.*')
            ->whereIn('automation_id', $automationIds)
            ->whereIn('status', [RunStatus::Succeeded, RunStatus::Failed])
            ->orderBy('automation_id')
            ->orderByDesc('id');
    }

    /**
     * Groups ended runs by automation id and selects the groups that exceed the history count.
     *
     * @param  Builder<self>  $query
     * @param  int  $kept
     */
    #[Scope]
    protected function historiesOver(Builder $query, int $kept): void
    {
        $query->ended()->groupBy('automation_id')->havingRaw('count(*) > ?', [$kept])->orderBy('automation_id');
    }

    /**
     * Loads the automation that owns each run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withAutomation(Builder $query): void
    {
        $query->with('automation');
    }

    /**
     * Keeps the runs that failed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function failed(Builder $query): void
    {
        $query->where('status', RunStatus::Failed);
    }

    /**
     * Keeps the runs that wait for their work since before the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function waitingSince(Builder $query, CarbonInterface $time): void
    {
        $query->where('status', RunStatus::Waiting)->where('created_at', '<', $time);
    }

    /**
     * Keeps the runs that left the receipt.
     *
     * @param  Builder<self>  $query
     * @param  string  $receipt
     */
    #[Scope]
    protected function withReceipt(Builder $query, string $receipt): void
    {
        $query->where('receipt', $receipt);
    }

    /**
     * Keeps the last run of one automation.
     *
     * @param  Builder<self>  $query
     * @param  string  $automationId
     */
    #[Scope]
    protected function newestOf(Builder $query, string $automationId): void
    {
        $query->where('automation_id', $automationId)->latest('id');
    }

    /**
     * Keeps the run for the occurrence.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function forOccurrence(Builder $query, string $key): void
    {
        $query->where('occurrence', $key);
    }
}
