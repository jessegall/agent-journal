<?php

declare(strict_types=1);

namespace App\Processes\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Processes\Events\ProcessOutputMoved;
use App\Processes\Events\ProcessOutputNumbered;
use App\Processes\Resources\ProcessOutputResource;
use App\Projects\Contracts\ProjectOwned;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectMembership;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The number a run goes on under once it outlasted its agent's wait; a run has one at most, and a number is never
 * given twice. Who may read it is its run's to say: ProcessOutputAccess resolves a number only through the run.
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
 *
 * @mixin \Eloquent
 */
final class ProcessOutput extends JournalModel implements ProjectOwned, ReadableModel
{
    use BoundedReads;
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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProcessOutputResource
    {
        return ProcessOutputResource::from($this);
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

    /**
     * The number the run was already given, so a move asked again answers the same one.
     */
    public static function findOfRun(string $runId): self|null
    {
        return self::query()->ofRun($runId)->first();
    }

    /**
     * Whether the run went on in the background under its number.
     */
    public static function hasMovedOnFor(string $runId): bool
    {
        return self::query()->ofRun($runId)->movedOn()->exists();
    }

    /**
     * The actor's newest numbered output, in whichever project it ran.
     */
    public static function findNewestOfActor(string $actorId): self|null
    {
        return self::query()->acrossProjects()->ofActor($actorId)->newestNumberFirst()->first();
    }

    public static function findByNumber(int $number): self|null
    {
        return self::query()->numbered($number)->first();
    }

    /**
     * The ids of every run that took an output number, in any project, as a subquery.
     *
     * @return Builder<self>
     */
    public static function findNumberedRunIds(): Builder
    {
        return self::query()->acrossProjects()->select('process_run_id');
    }

    // ----------[ Scopes ]----------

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
}
