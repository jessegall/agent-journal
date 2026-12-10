<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Project\ProjectMembership;
use App\Deprecated\Processes\Events\ProcessOutputMoved;
use App\Deprecated\Processes\Events\ProcessOutputNumbered;
use App\Deprecated\Processes\Resources\ProcessOutputResource;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Processes\Models\ProcessRun;

/**
 * The number a run goes on under once it outlasted its agent's wait; a run has one at most, and a number is never
 * given twice. Who may read it is its run's to say: a number is read only through the run that holds it.
 *
 * @property string $id
 * @property int $number
 * @property string|null $project_id
 * @property string $process_run_id
 * @property string|null $actor_type
 * @property string|null $actor_id
 * @property int|null $waited_seconds
 * @property CarbonImmutable $moved_at
 * @property CarbonImmutable|null $moved_on_at
 * @property-read ProcessRun $processRun
 * @property-read Project|null $project
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ProcessOutput extends JournalModel implements ProjectOwned
{
    use Linkable;
    use ProjectMembership;

    public const string CREATED_AT = 'moved_at';

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'waited_seconds' => 'integer',
            'moved_at' => 'immutable_datetime',
            'moved_on_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Numbers the run under the next free number; it stays in the foreground until it moves on.
     */
    public static function create(ProcessRun $run): self
    {
        $output = new self();
        $output->setRun($run);
        $output->saveAndAssert();
        $output->raise(new ProcessOutputNumbered($run->id, $output->number, $run->owningActor()));

        return $output;
    }

    // ----------[ Mutations ]----------

    /**
     * The run outlasted its agent's wait of this long and goes on in the background under its number, once only.
     */
    public function moveOn(int $waitedSeconds): void
    {
        if ($this->hasMovedOn()) {
            return;
        }

        $this->waited_seconds = $waitedSeconds;
        $this->moved_on_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new ProcessOutputMoved($this->process_run_id, $this->number));
    }

    // ----------[ Predicates ]----------

    public function hasMovedOn(): bool
    {
        return $this->moved_on_at !== null;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProcessOutputResource
    {
        return ProcessOutputResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Internals ]----------

    private function setRun(ProcessRun $run): void
    {
        $this->number = (int) self::query()->getConnection()->scalar("select nextval('process_output_numbers')");
        $this->project_id = $run->project_id;
        $this->process_run_id = $run->id;
        $this->actor_type = $run->actor_type;
        $this->actor_id = $run->actor_id;
    }

    // ----------[ Queries ]----------

    protected static function showsGlobalRecords(): bool
    {
        return true;
    }

    // ----------[ Scopes ]----------

    /**
     * Only the id of the run each output belongs to, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function runIds(Builder $query): void
    {
        $query->select('process_run_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function movedOn(Builder $query): void
    {
        $query->whereNotNull('moved_on_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRun(Builder $query, string $runId): void
    {
        $query->where('process_run_id', $runId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function numbered(Builder $query, int $number): void
    {
        $query->where('number', $number);
    }

    /**
     * The process run the record belongs to.
     *
     * @return BelongsTo<ProcessRun, $this>
     */
    public function processRun(): BelongsTo
    {
        return $this->belongsTo(ProcessRun::class, 'process_run_id');
    }
}
