<?php

declare(strict_types=1);

namespace Domain\Reporting\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Reporting\Enums\ReporterRunStatus;
use Domain\Reporting\Events\ReporterRunFiled;
use Domain\Reporting\Resources\ReporterRunResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * One time the reporter ran: the agent that read the window from its start to its end, and the report it filed. A
 * run is the journal's own record, seen by whoever asks, so it is not scoped to an owning actor.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property CarbonImmutable $window_from
 * @property CarbonImmutable $window_until
 * @property ReporterRunStatus $status
 * @property string|null $report_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class ReporterRun extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'window_from' => 'immutable_datetime',
            'window_until' => 'immutable_datetime',
            'status' => ReporterRunStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The run of the agent just started to report on the window.
     */
    public static function create(ActorReference $reporter, CarbonImmutable $from, CarbonImmutable $until): self
    {
        $run = new self();
        $run->window_from = $from;
        $run->window_until = $until;
        $run->status = ReporterRunStatus::Running;
        $run->actor_type = $reporter->actorType();
        $run->actor_id = $reporter->actorId();
        $run->saveAndAssert();

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * The run's agent filed its report: the run ends with it.
     */
    public function fileReport(string $reportId): void
    {
        $this->report_id = $reportId;
        $this->status = ReporterRunStatus::Filed;
        $this->saveAndAssert();
        $this->raise(new ReporterRunFiled($this->id, $reportId));
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ReporterRunResource
    {
        return ReporterRunResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The run the agent works on now; none when the agent runs no report.
     */
    public static function findRunningOf(ActorReference $reporter): self|null
    {
        return self::query()->ofReporter($reporter)->running()->first();
    }

    /**
     * The run the agent works on now, locked for its end; none when the agent runs no report.
     */
    public static function findLockedRunningOf(ActorReference $reporter): self|null
    {
        return self::query()->ofReporter($reporter)->running()->lockForUpdate()->first();
    }

    /**
     * The newest run that filed its report; none when no report was filed yet.
     */
    public static function findNewestFiled(): self|null
    {
        return self::query()->filed()->newestWindowFirst()->first();
    }

    /**
     * Whether any run started at or after the moment.
     */
    public static function hasStartedSince(CarbonImmutable $moment): bool
    {
        return self::query()->startedSince($moment)->exists();
    }

    /**
     * When the newest run's window ended, where the next one starts; the moment given when none ran yet.
     */
    public static function resolveNextWindowStart(CarbonImmutable $firstStart): CarbonImmutable
    {
        $newest = self::query()->newestWindowFirst()->first();

        if ($newest === null) {
            return $firstStart;
        }

        return $newest->window_until;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofReporter(Builder $query, ActorReference $reporter): void
    {
        $query->where('actor_type', $reporter->actorType())->where('actor_id', $reporter->actorId());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function running(Builder $query): void
    {
        $query->where('status', ReporterRunStatus::Running);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function filed(Builder $query): void
    {
        $query->where('status', ReporterRunStatus::Filed);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function startedSince(Builder $query, CarbonImmutable $moment): void
    {
        $query->where('created_at', '>=', $moment);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestWindowFirst(Builder $query): void
    {
        $query->orderByDesc('window_until');
    }
}
