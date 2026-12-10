<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Enums\RunResultSource;
use App\Deprecated\Processes\Events\RunOutcomeRecorded;
use App\Deprecated\Processes\Resources\RunOutcomeResource;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Processes\Models\ProcessRun;

/**
 * @property string $id
 * @property string $run_id
 * @property string $attempt_id
 * @property RunLogicalResult $result
 * @property RunResultSource $source
 * @property int $version
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read ProcessRun $run
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('run_outcomes')]
final class RunOutcome extends JournalModel
{
    use Linkable;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'result' => RunLogicalResult::class,
            'source' => RunResultSource::class,
            'version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The attempt's first result, raising that it was recorded. The caller has asked, under the run's lock, that the
     * attempt has none yet.
     */
    public static function create(
        ProcessRun $run,
        string $attemptId,
        RunLogicalResult $result,
        RunResultSource $source,
    ): self {
        $outcome = new self();
        $outcome->setOutcome($run, $attemptId, $result, $source);

        $outcome->saveAndAssert();

        $outcome->raise(new RunOutcomeRecorded($run->id, $attemptId, $result, false, $outcome->version));

        return $outcome;
    }

    // ----------[ Mutations ]----------

    /**
     * A genuine signed result replaces the provisional one in place, keeping the row and its read state elsewhere.
     */
    public function correct(RunLogicalResult $result, RunResultSource $source): void
    {
        $this->result = $result;
        $this->source = $source;
        $this->version++;
        $this->saveAndAssert();
        $this->raise(new RunOutcomeRecorded($this->run_id, $this->attempt_id, $result, true, $this->version));
    }

    // ----------[ Predicates ]----------

    public function isProvisional(): bool
    {
        return ! $this->source->isAuthoritative();
    }

    public function isResult(RunLogicalResult $result): bool
    {
        return $this->result === $result;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): RunOutcomeResource
    {
        return RunOutcomeResource::from($this);
    }

    // ----------[ Internals ]----------

    private function setOutcome(
        ProcessRun $run,
        string $attemptId,
        RunLogicalResult $result,
        RunResultSource $source,
    ): void {
        $this->run_id = $run->id;
        $this->attempt_id = $attemptId;
        $this->result = $result;
        $this->source = $source;
        $this->version = 1;

        $this->id = $this->newUniqueId();
    }

    // ----------[ Scopes ]----------

    /**
     * The outcomes of the runs the subquery names.
     *
     * @param  Builder<self>  $query
     * @param  Builder<ProcessOutput> | Builder<ProcessRun>  $ids
     */
    #[Scope]
    protected function ofRunsIn(Builder $query, Builder $ids): void
    {
        $query->whereIn('run_id', $ids);
    }

    /**
     * The attempt's outcome.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRun(Builder $query, string $runId): void
    {
        $query->where('run_id', $runId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAttempt(Builder $query, string $attemptId): void
    {
        $query->where('attempt_id', $attemptId);
    }

    /**
     * The run the record belongs to.
     *
     * @return BelongsTo<ProcessRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ProcessRun::class, 'run_id');
    }
}
