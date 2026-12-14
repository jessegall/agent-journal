<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Exceptions\VolumeRefused;
use Closure;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageLock;
use Domain\Projects\Models\StorageOperation;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use PhpOption\None;
use PhpOption\Option;

/**
 * Work on storage in named steps: it skips the steps its operation finished before, writes its progress after each, and ends
 * the operation. Every step is safe to run twice.
 */
abstract class StorageJob implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public int $tries = 1;

    final public function __construct(
        public readonly string $projectId,
        public readonly string $operationId,
    ) {}

    /**
     * The steps in order; the last one gives the volume the work made, if it made one.
     *
     * @return list<Closure(Project, StorageOperation): Option<VolumeInspectionData>>
     */
    abstract protected function steps(): array;

    /**
     * Waits while an agent writes in the operation's storage; no new agent starts writing in it while the work runs.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    protected function waitForWriters(Project $project, StorageOperation $operation): Option
    {
        $storage = $project->getStorage($operation->storage_id);
        $writer = StorageLock::query()->heldNear($storage->location, $storage->identity)->option();

        foreach ($writer as $lock) {
            throw StorageWorkWaiting::forWriter($lock->holder_name);
        }

        return None::create();
    }

    /**
     * One run of the same operation at a time.
     */
    public function uniqueId(): string
    {
        return $this->operationId;
    }

    /**
     * Does the steps the operation still has; an operation that ended or is gone is left alone.
     */
    final public function handle(CommandBus $commands): void
    {
        foreach ($this->runningOperation() as $running) {
            $this->run($commands, $running);
        }
    }

    /**
     * Writes down that the work broke off on an error nobody foresaw and is tried again, as running work is.
     */
    final public function failed(): void
    {
        $commands = Container::getInstance()->make(CommandBus::class);
        $outcome = __('projects.storage_job.trying_again');

        foreach ($this->runningOperation() as $running) {
            $this->record($commands, StorageOperationStatus::Running, $running->progress, $outcome, None::create());
        }
    }

    /**
     * Runs the steps after the one the operation finished last, and records how the work ended.
     */
    private function run(CommandBus $commands, StorageOperation $operation): void
    {
        $project = Project::findById($this->projectId)->get();
        $steps = $this->steps();
        $volume = None::create();
        $progress = $operation->progress;

        try {
            foreach (array_slice($steps, $operation->progress, null, true) as $index => $step) {
                $volume = $step($project, $operation);
                $progress = $index + 1;

                $this->record($commands, StorageOperationStatus::Running, $progress, '', None::create());
            }
        } catch (StorageWorkWaiting $waiting) {
            $this->record($commands, StorageOperationStatus::Running, $progress, $waiting->getMessage(), None::create());

            return;
        } catch (DomainRefusal|VolumeRefused $failure) {
            $this->record($commands, StorageOperationStatus::Failed, $operation->progress, $failure->getMessage(), None::create());

            return;
        }

        $this->record($commands, StorageOperationStatus::Done, count($steps), '', $volume);
    }

    /**
     * Writes down how far the work came.
     *
     * @param  CommandBus  $commands
     * @param  StorageOperationStatus  $status
     * @param  int  $progress
     * @param  string  $outcome
     * @param  Option<VolumeInspectionData>  $volume
     */
    private function record(CommandBus $commands, StorageOperationStatus $status, int $progress, string $outcome, Option $volume): void
    {
        $data = UpdateStorageOperationData::from([
            'status' => $status,
            'progress' => $progress,
            'outcome' => $outcome,
            'volume' => $volume,
        ]);

        $commands->dispatch(new UpdateStorageOperationCommand($this->projectId, $this->operationId, $data));
    }

    /**
     * The job's operation; none when it ended or is gone.
     *
     * @return Option<StorageOperation>
     */
    private function runningOperation(): Option
    {
        return Project::findById($this->projectId)->flatMap($this->operationIn(...))->filter(self::isRunning(...));
    }

    /**
     * The job's operation in the project.
     *
     * @param  Project  $project
     * @return Option<StorageOperation>
     */
    private function operationIn(Project $project): Option
    {
        $operation = $project->allOperations()->firstWhere('id', $this->operationId);

        return Option::fromValue($operation);
    }

    /**
     * Whether the work still goes on.
     */
    private static function isRunning(StorageOperation $operation): bool
    {
        return $operation->isRunning();
    }
}
