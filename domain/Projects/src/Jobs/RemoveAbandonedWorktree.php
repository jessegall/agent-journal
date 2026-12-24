<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Data\DeleteProjectStorageData;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\StorageContentsReader;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Deletes a worktree whose agent is gone, unless it holds files no commit has. Its commits stay on its branch in the
 * repository of the project, and files Git ignores go with it.
 */
final class RemoveAbandonedWorktree implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public int $tries = 1;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 900;

    public function __construct(
        public readonly string $projectId,
        public readonly string $storageId,
    ) {}

    /**
     * One run for the same worktree at a time.
     */
    public function uniqueId(): string
    {
        return $this->storageId;
    }

    /**
     * Starts the deletion with exactly the contents that were read, so a file made since then keeps the worktree.
     */
    public function handle(StorageContentsReader $reader, CommandBus $commands): void
    {
        $project = Project::query()->findOrFail($this->projectId);
        $storage = $project->getStorage($this->storageId);

        if (! $storage->isDeletable()) {
            return;
        }

        $contents = $reader->contentsOf($storage->asResource());

        if ($contents->hasUncommittedFiles()) {
            return;
        }

        $data = DeleteProjectStorageData::new($contents->fingerprint);

        $commands->dispatch(new DeleteProjectStorageCommand($this->projectId, $this->storageId, $data));
    }
}
