<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Docker\Exceptions\VolumeRefused;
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
use Illuminate\Queue\MaxAttemptsExceededException;
use Throwable;

/**
 * Work on storage in named steps: it skips the steps its operation finished before, writes its progress after each, and ends
 * the operation. Every step is safe to run twice.
 */
abstract class StorageJob implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public int $tries = 1;

    /**
     * Copying or backing up a project can take minutes: it runs on the worker for long jobs.
     */
    public string $connection = 'long';

    /**
     * The longest one job may take, in seconds: a copy of an hour, its comparison of an hour, and the steps around them.
     */
    public int $timeout = 10_800;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 300;

    final public function __construct(
        public readonly string $projectId,
        public readonly string $operationId,
    ) {}

    /**
     * The steps in order, each with what it found or made.
     *
     * @return list<Closure> each takes the project and the work, with what else it asks for, and gives its result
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
    final public function handle(CommandBus $commands, Container $container): void
    {
        foreach (Project::findById($this->projectId) as $project) {
            foreach ($project->getRunningOperations([$this->operationId]) as $running) {
                $this->run($commands, $container, $project, $running);
            }
        }
    }

    /**
     * Writes down that the try broke off on an error nobody foresaw; the work is tried again until it fails too often.
     */
    final public function failed(Throwable $exception): void
    {
        $commands = Container::getInstance()->make(CommandBus::class);
        $data = BreakOffStorageOperationData::new(self::reasonOf($exception));

        foreach (Project::findById($this->projectId) as $project) {
            foreach ($project->getRunningOperations([$this->operationId]) as $running) {
                $commands->dispatch(new BreakOffStorageOperationCommand($project->id, $running->id, $data));
            }
        }
    }

    /**
     * Why the job broke off; one the queue stopped names only itself, so its reason is given in words.
     */
    private static function reasonOf(Throwable $exception): string
    {
        if ($exception instanceof MaxAttemptsExceededException) {
            return __('projects.storage_job.cut_off');
        }

        return $exception->getMessage();
    }

    /**
     * Runs the steps after the one the operation finished last, each given the project, the operation and the services
     * it names. Each is saved with what it gave, the last one with the end, so work that broke off goes on at the step
     * whose result is not saved.
     */
    private function run(
        CommandBus $commands,
        Container $container,
        Project $project,
        StorageOperation $operation,
    ): void {
        $steps = $this->steps();
        $progress = min($operation->progress, count($steps) - 1);

        try {
            foreach (array_slice($steps, $progress, null, true) as $index => $step) {
                $result = $container->call($step, [
                    'project' => $project,
                    'operation' => $operation,
                ]);

                $reached = $index + 1;
                $status = $reached === count($steps) ? StorageOperationStatus::Done : StorageOperationStatus::Running;

                $state = StorageOperationStateData::from([
                    'status' => $status,
                    'progress' => $reached,
                ]);

                $this->record($commands, $state, $result);

                $progress = $reached;
            }
        } catch (StorageWorkWaiting $waiting) {
            $this->recordNothing($commands, StorageOperationStatus::Running, $progress, $waiting->getMessage());
        } catch (DomainRefusal|VolumeRefused $failure) {
            $reason = $failure->getMessage();

            // The steps recorded before the failure stay counted, so the operation shows how far it came.
            $this->recordNothing($commands, StorageOperationStatus::Failed, $progress, $reason);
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
        $data = UpdateStorageOperationData::new($state, $result);

        $commands->dispatch(new UpdateStorageOperationCommand($this->projectId, $this->operationId, $data));
    }
}
