<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Options\Option;
use Closure;
use Domain\Projects\Commands\BreakOffStorageOperation\BreakOffStorageOperationCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\BreakOffStorageOperationData;
use Domain\Projects\Data\StorageOperationStateData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Exceptions\StorageWorkWaiting;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageLock;
use Domain\Projects\Models\StorageOperation;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Throwable;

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
     * The steps in order, each with what it found or made.
     *
     * @return list<Closure(Project, StorageOperation): StorageStepResultData>
     */
    abstract protected function steps(): array;

    /**
     * Waits while an agent writes in the operation's storage; no new agent starts writing in it while the work runs.
     */
    protected function waitForWriters(Project $project, StorageOperation $operation): StorageStepResultData
    {
        $storage = $project->getStorage($operation->storage_id);
        $writer = StorageLock::queryUnder(Project::query())->heldNear($storage)->option();

        foreach ($writer as $lock) {
            throw StorageWorkWaiting::forWriter($lock->holder_name);
        }

        return StorageStepResultData::nothing();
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
     * Writes down that the try broke off on an error nobody foresaw; the work is tried again until it fails too often.
     */
    final public function failed(Throwable $exception): void
    {
        $commands = Container::getInstance()->make(CommandBus::class);
        $data = BreakOffStorageOperationData::from(['error' => $exception->getMessage()]);

        foreach ($this->runningOperation() as $running) {
            $commands->dispatch(new BreakOffStorageOperationCommand($this->projectId, $running->id, $data));
        }
    }

    /**
     * Runs the steps after the one the operation finished last. Each is saved with what it gave, the last one with the end,
     * so work that broke off goes on at the step whose result is not saved.
     */
    private function run(CommandBus $commands, StorageOperation $operation): void
    {
        $project = Project::findById($this->projectId)->get();
        $steps = $this->steps();
        $progress = min($operation->progress, count($steps) - 1);

        try {
            foreach (array_slice($steps, $progress, null, true) as $index => $step) {
                $result = $step($project, $operation);
                $progress = $index + 1;
                $status = $progress === count($steps) ? StorageOperationStatus::Done : StorageOperationStatus::Running;

                $state = StorageOperationStateData::from([
                    'status' => $status,
                    'progress' => $progress,
                ]);

                $this->record($commands, $state, $result);
            }
        } catch (StorageWorkWaiting $waiting) {
            $this->recordNothing($commands, StorageOperationStatus::Running, $progress, $waiting->getMessage());
        } catch (DomainRefusal|VolumeRefused $failure) {
            $reason = $failure->getMessage();

            $this->recordNothing($commands, StorageOperationStatus::Failed, $operation->progress, $reason);
        }
    }

    /**
     * Writes down how the work stands when no step was done.
     */
    private function recordNothing(
        CommandBus $commands,
        StorageOperationStatus $status,
        int $progress,
        string $outcome,
    ): void {
        $state = StorageOperationStateData::from([
            'status' => $status,
            'progress' => $progress,
            'outcome' => $outcome,
        ]);

        $this->record($commands, $state, StorageStepResultData::nothing());
    }

    /**
     * Writes down how far the work came, with what the step gave.
     */
    private function record(CommandBus $commands, StorageOperationStateData $state, StorageStepResultData $result): void
    {
        $data = UpdateStorageOperationData::from([
            'state' => $state,
            'result' => $result,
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
