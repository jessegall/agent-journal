<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Projects\Models\ProjectLeftover;
use Domain\Projects\Commands\MoveProjectStorage\MoveProjectStorageCommand;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\SharedProjectsFolder;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queues the job of every running operation, and starts moving each folder an older version left in the shared projects
 * folder into a volume of its own.
 */
final class ResumeStorageWork implements BusMessage, ShouldQueue
{
    /**
     * Queues the job of every running operation; a job of the same operation already queued is not queued twice. A folder
     * that is busy now is moved at a later run.
     */
    public function handle(Dispatcher $jobs, CommandBus $commands, SharedProjectsFolder $sharedFolder): void
    {
        foreach (Project::query()->get()->load('runningOperations') as $project) {
            foreach ($project->runningOperations as $operation) {
                foreach ($operation->type->jobFor($project->id, $operation->id) as $job) {
                    $jobs->dispatch($job);
                }
            }

            foreach ($project->allStorages()->filter(static fn (ProjectStorage $storage): bool => self::isLeftInSharedFolder($storage, $sharedFolder)) as $storage) {
                self::moveWhenIdle($project, $storage, $commands);
            }
        }

        foreach (ProjectLeftover::query()->uncleaned()->get() as $leftover) {
            $jobs->dispatch(new RemoveProjectLeftover($leftover->id));
        }
    }

    /**
     * Whether the storage is a ready folder in the shared projects folder, where older versions kept clones and copies.
     */
    private static function isLeftInSharedFolder(ProjectStorage $storage, SharedProjectsFolder $sharedFolder): bool
    {
        return $storage->type->is(StorageType::Folder)
            && $storage->status->is(ProjectStorageStatus::Ready)
            && $sharedFolder->contains($storage->location);
    }

    /**
     * Starts moving the folder when no work goes on in it and no agent writes in it; a busy one stays for a later run.
     */
    private static function moveWhenIdle(Project $project, ProjectStorage $storage, CommandBus $commands): void
    {
        $isBusy = $project->hasRunningOperationsOn($storage->id) || $project->hasWritersIn($storage->id);

        if (! $isBusy) {
            $commands->dispatch(new MoveProjectStorageCommand($project->id, $storage->id));
        }
    }
}
