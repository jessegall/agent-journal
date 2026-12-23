<?php

declare(strict_types=1);

namespace Domain\Automation\Models;

use App\Engine\Bus\Data\CauseData;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Data\SkippedTimesData;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Events\AutomationEvent;
use Domain\Automation\Models\Concerns\Api\AutomationRunRelationApi;
use Domain\Automation\Resources\AutomationRunResource;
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
 * @property ClearableOption<CauseData> $cause
 * @property int $times
 * @property ClearableOption<string> $scheduled_until
 * @property-read Automation $automation
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forOccurrence(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingSince(\Carbon\CarbonInterface $time)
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
    ];

    /**
     * {@inheritDoc}
     *
     * @column receipt \App\Engine\Options\ClearableOption<string>
     * @column reason \App\Engine\Options\ClearableOption<string>
     * @column finished_at \App\Engine\Options\ClearableOption<string>
     * @column cause \App\Engine\Options\ClearableOption<\App\Engine\Bus\Data\CauseData>
     * @column scheduled_until \App\Engine\Options\ClearableOption<string>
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
            'cause' => ClearableOption::asCast(CauseData::class),
            'times' => 'integer',
            'scheduled_until' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its automation, as the one run it has for the occurrence.
     */
    public static function create(Automation $automation, OccurrenceData $occurrence): self
    {
        $run = new self();

        $run->setAutomation($automation);

        $run->occurrence = $occurrence->key;
        $run->scheduled_at = $occurrence->scheduledAt;
        $run->version = $occurrence->version;
        $run->cause = $occurrence->cause;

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
     * Made only by its automation, for the times it did not run for.
     */
    public static function skip(Automation $automation, SkippedTimesData $skipped): self
    {
        $run = new self();

        $run->setAutomation($automation);

        $run->fillFromData($skipped);

        $run->occurrence = "skipped:{$automation->version}:{$skipped->scheduledAt->toIso8601ZuluString()}";
        $run->version = $automation->version;

        $run->endAs(RunStatus::Skipped);

        return $run;
    }

    // ----------[ Mutations ]----------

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
        $this->endAs(RunStatus::Cancelled);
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

    // ----------[ Getters ]----------

    /**
     * What the work of the run follows from: the chain that led to it with its automation, or a new one.
     */
    public function causeOfWork(): CauseData
    {
        $step = RecordReference::to(Automation::class, $this->automation_id)->toText();

        return $this->cause
            ->map(static fn (CauseData $cause): CauseData => $cause->followedBy($step))
            ->getOrCall(fn (): CauseData => CauseData::startedBy($this->id, $step));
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
