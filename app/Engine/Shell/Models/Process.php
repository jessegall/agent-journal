<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Casts\DriverCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\StopProcessData;
use App\Engine\Shell\Dto\CreateProcessData;
use App\Engine\Shell\Dto\ProcessReadiness;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Concerns\Api\ProcessRelationApi;
use App\Engine\Shell\Models\Support\ProcessOutputColumn;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Override;

/**
 * One shell command an agent ran in a driver run: its command line, what it printed and whether it still runs.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $run_id
 * @property string $tool_call_id
 * @property string $command
 * @property-read ClearableOption<string> $output
 * @property-write string|Option<string> $output
 * @property ProcessStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ClearableOption<string> $name
 * @property-write string|Option<string> $name
 * @property-read ClearableOption<int> $exit_code
 * @property-write int|Option<int> $exit_code
 * @property-read ClearableOption<string> $working_folder
 * @property-write string|Option<string> $working_folder
 * @property class-string<Driver> $driver
 * @property-read DriverRun $run
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forRun(string $runId, string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> inBackgroundOf(string $subject)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> runIdOf(string $processId)
 * @method static \App\Engine\Domains\ModelQuery<static> runningInBackground()
 * @method static \App\Engine\Domains\ModelQuery<static> runningInFolders(list<string> $folders)
 * @method static \App\Engine\Domains\ModelQuery<static> withOutputEnd()
 * @method static \App\Engine\Domains\ModelQuery<static> withToolCall(string $runId, string $toolCallId)
 *
 * @mixin \Eloquent
 */
#[Table('processes')]
final class Process extends RootModel
{
    use BelongsToOneActor;
    use ProcessRelationApi;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ProcessStatus::Running,
    ];

    /**
     * @column driver class-string<\App\Engine\Drivers\Contracts\Driver>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => ProcessStatus::class,
            'output' => ClearableOption::class,
            'name' => ClearableOption::class,
            'exit_code' => ClearableOption::class,
            'working_folder' => ClearableOption::class,
            'driver' => DriverCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the process running the command in the run, as the run's actor.
     */
    public static function create(Actor $actor, DriverRun $run, CreateProcessData $data): self
    {
        $process = new self();

        $process->fillFromData($data);

        $process->startIn($actor, $run);

        return $process;
    }

    /**
     * Creates a process that runs beside the agent's turns; its own id stands in for the tool call a shell command has.
     */
    public static function createInBackground(
        Actor $actor,
        DriverRun $run,
        ProcessReadiness $readiness,
        CreateBackgroundProcessData $data,
    ): self {
        self::assertStartableIn($actor, $run, $readiness);

        $process = new self();

        $process->fillFromData($data);

        $process->id = $process->newUniqueId();
        $process->tool_call_id = $process->id;

        $process->startIn($actor, $run);

        return $process;
    }

    // ----------[ Mutations ]----------

    /**
     * Finishes the process with its output and the code it ended with.
     */
    public function finish(FinishProcessData $data): void
    {
        $this->assertRunning();

        $this->fillFromData($data);

        $this->status = ProcessStatus::Finished;

        $this->save();

        $this->raise(new ProcessFinished($this->id, $this->actor_id));
    }

    /**
     * Stops the process, with what it printed until then.
     */
    public function stop(StopProcessData $data): void
    {
        $this->assertRunning();

        $this->fillFromData($data);

        $this->status = ProcessStatus::Stopped;

        $this->save();

        $this->raise(new ProcessFinished($this->id, $this->actor_id));
    }

    // ----------[ Relations ]----------

    /**
     * The driver run the process runs in.
     *
     * @return BelongsTo<DriverRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(DriverRun::class, 'run_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the process still runs or ran at least the given seconds.
     */
    public function hasRunFor(int $seconds): bool
    {
        $endedAt = $this->status->is(ProcessStatus::Running) ? now() : $this->updated_at;

        return $this->created_at !== null && $this->created_at->diffInSeconds($endedAt) >= $seconds;
    }

    /**
     * Whether the process ended and ended well, with code 0.
     */
    public function hasSucceeded(): bool
    {
        return $this->status->is(ProcessStatus::Finished) && $this->exit_code->getOrElse(1) === 0;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProcessResource
    {
        return ProcessResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a background process of a run that is not the actor's own, or one its launcher cannot start now.
     *
     * @param  Actor  $actor
     * @param  DriverRun  $run
     * @param  ProcessReadiness  $readiness
     *
     * @throws ProcessRefused
     */
    private static function assertStartableIn(Actor $actor, DriverRun $run, ProcessReadiness $readiness): void
    {
        if ($run->actor_id !== $actor->getKey()) {
            throw ProcessRefused::noActiveRun();
        }

        foreach ($readiness->refusal as $reason) {
            throw ProcessRefused::notReady($reason);
        }
    }

    /**
     * Refuses a process that has ended already.
     */
    private function assertRunning(): void
    {
        if ($this->status->isNot(ProcessStatus::Running)) {
            throw ProcessRefused::finished($this->id);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Saves the new process as one of the actor's run, on its driver and in its working folder.
     */
    private function startIn(Actor $actor, DriverRun $run): void
    {
        $this->setActor($actor);

        $this->setRun($run);

        $this->driver = $run->driver;
        $this->working_folder = $run->working_folder;

        $this->save();

        $this->raise(new ProcessCreated($this->id, $this->actor_id));
    }

    // ----------[ Scopes ]----------

    /**
     * The id of the run the process ran in.
     *
     * @param  Builder<self>  $query
     * @param  string  $processId
     */
    #[Scope]
    protected function runIdOf(Builder $query, string $processId): void
    {
        $query->whereKey($processId)->select('run_id');
    }

    /**
     * The processes with only the end of their output, the last characters a reader shows.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withOutputEnd(Builder $query): void
    {
        $query->select([
            'id',
            'actor_id',
            'run_id',
            'tool_call_id',
            'command',
            'status',
            'name',
            'exit_code',
            'working_folder',
            'driver',
            'created_at',
            'updated_at',
            ProcessOutputColumn::end(),
        ]);
    }

    /**
     * Limits the processes to those an agent started in the background that still run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function runningInBackground(Builder $query): void
    {
        $query->whereNotNull('name')->where('status', ProcessStatus::Running);
    }

    /**
     * Limits the processes to those that still run in one of the folders.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $folders
     */
    #[Scope]
    protected function runningInFolders(Builder $query, array $folders): void
    {
        $query->whereIn('working_folder', $folders)->where('status', ProcessStatus::Running);
    }

    /**
     * Limits the processes to those an agent started in the background in a run for the subject.
     *
     * @param  Builder<self>  $query
     * @param  string  $subject
     */
    #[Scope]
    protected function inBackgroundOf(Builder $query, string $subject): void
    {
        $query->whereNotNull('name')->whereExists(
            static fn (Query\Builder $runs) => $runs->from('driver_runs')
                ->whereColumn('driver_runs.id', 'processes.run_id')
                ->where('driver_runs.subject', $subject),
        );
    }

    /**
     * Orders the processes by when they started, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * Limits the processes to the actor's.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Limits the processes to those of the run, started by its actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     * @param  string  $actorId
     */
    #[Scope]
    protected function forRun(Builder $query, string $runId, string $actorId): void
    {
        $query->forActor($actorId)->where('run_id', $runId);
    }

    /**
     * Limits the processes to those of the tool call in the run.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     * @param  string  $toolCallId
     */
    #[Scope]
    protected function withToolCall(Builder $query, string $runId, string $toolCallId): void
    {
        $query->where('run_id', $runId)->where('tool_call_id', $toolCallId);
    }
}
