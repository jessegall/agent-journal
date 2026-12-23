<?php

declare(strict_types=1);

namespace Domain\Automation\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Records\Attributes\ReloadSignal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Data\OutcomeData;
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
 * One time an automation ran, or is about to: the occurrence it ran for, how it ended and what proves it.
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
 * @property-read Automation $automation
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forOccurrence(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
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
    protected $attributes = ['status' => RunStatus::Waiting];

    /**
     * {@inheritDoc}
     *
     * @column receipt \App\Engine\Options\ClearableOption<string>
     * @column reason \App\Engine\Options\ClearableOption<string>
     * @column finished_at \App\Engine\Options\ClearableOption<string>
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

        $run->save();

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
