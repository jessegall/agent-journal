<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteProjectStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\DeleteProjectStorageData;
use Domain\Projects\Jobs\DeleteProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Generator;

#[Handles(DeleteProjectStorageCommand::class)]
final readonly class DeleteProjectStorageHandler extends CommandHandler
{
    public function __construct(
        private CheckoutGitRunner $git,
        private FolderSourceResolver $folderSources,
    ) {}

    /**
     * The work that deletes the storage, done by its job after the commit.
     */
    public function handle(
        DeleteProjectStorageCommand $command,
        Project $project,
        DeleteProjectStorageData $data,
    ): Generator {
        $storage = $project->getStorage($command->storageId);

        $storage->assertDeletable();

        $contents = $this->git->contentsOf($this->folderSources->sourceOf($storage));
        $storage = $project->getStorage($command->storageId);
        $operation = $project->startDeletionOf($storage, $contents, $data);

        yield new DeleteProjectVolume($command->projectId, $operation->id);

        return $operation;
    }
}
