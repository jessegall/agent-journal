<?php

declare(strict_types=1);

namespace App\Processes\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Events\RunOutcomeRecorded;
use App\Processes\Resources\RunOutcomeResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $run_id
 * @property string $attempt_id
 * @property RunLogicalResult $result
 * @property RunResultSource $source
 * @property int $version
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('run_outcomes')]
final class RunOutcome extends JournalModel implements ReadableModel
{
    use BoundedReads;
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
     * The attempt's first result, unless it already has one; only the call that recorded it raises the fact.
     */
    public static function create(
        ProcessRun $run,
        string $attemptId,
        RunLogicalResult $result,
        RunResultSource $source,
    ): self {
        $outcome = new self();
        $outcome->setOutcome($run, $attemptId, $result, $source);

        if ($outcome->insertIfAbsent()) {
            $outcome->raise(new RunOutcomeRecorded($run->id, $attemptId, $result, false, $outcome->version));
        }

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

    // ----------[ Transformers ]----------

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

    // ----------[ Queries ]----------

    /**
     * The version of the run's result now; 0 while it has none.
     */
    public static function resolveVersionOf(string $runId): int
    {
        return (int) self::query()->ofRun($runId)->max('version');
    }

    /**
     * When the newest outcome of the actor's runs that went on under an output number was recorded, if one was.
     */
    public static function resolveNewestNumberedOfActor(string $actorId): CarbonImmutable|null
    {
        $newest = self::query()->ofNumberedRunsOfActor($actorId)->max('created_at');

        if ($newest === null) {
            return null;
        }

        return CarbonImmutable::parse((string) $newest);
    }

    /**
     * The result of the run's current attempt, when one was recorded.
     *
     * @return Option<self>
     */
    public static function findForRun(ProcessRun $run): Option
    {
        $runOutcome = self::query()->ofAttempt($run->attempt_id)->first();

        return Option::fromValue($runOutcome);
    }

    /**
     * The attempt's result under its row lock, when one was recorded.
     *
     * @return Option<self>
     */
    public static function findLockedForAttempt(string $attemptId): Option
    {
        $runOutcome = self::query()->ofAttempt($attemptId)->lockForUpdate()->first();

        return Option::fromValue($runOutcome);
    }

    // ----------[ Scopes ]----------

    /**
     * The outcomes of the actor's runs that took an output number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofNumberedRunsOfActor(Builder $query, string $actorId): void
    {
        $query->whereIn('run_id', ProcessOutput::findNumberedRunIds())->whereIn('run_id', ProcessRun::findIdsOfActor($actorId));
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
}
