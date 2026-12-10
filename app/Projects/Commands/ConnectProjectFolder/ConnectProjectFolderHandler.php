<?php

declare(strict_types=1);

namespace App\Projects\Commands\ConnectProjectFolder;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\CreateProject\CreateProjectCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Jobs\PrepareProjectFolder;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\ProjectExportCatalogue;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use PhpOption\Option;

/**
 * Connects an exported folder: the folder of the export, made with a project of its own the first time, is checked
 * again and prepared.
 */
#[Atomic]
final readonly class ConnectProjectFolderHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ProjectFolderResolver<Option<ProjectFolder>>  $folder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(ProjectFolderResolver::OF_EXPORT)]
        private ProjectFolderResolver $folder,

        // ----------[ Dependencies ]----------

        private ProjectExportCatalogue $exports,

    ) {}

    /**
     * @return Generator<int, CreateProjectCommand|PrepareProjectFolder, mixed, void>
     *
     * @throws ProjectFolderRefused when the export is unknown or its folder was removed
     */
    public function handle(ConnectProjectFolderCommand $command): Generator
    {
        $exportId = $command->exportId;

        $unknown = ProjectFolderRefused::unknownExport($exportId);

        $this->exports->find($exportId)->getOrThrow($unknown);

        $found = $this->folder->resolve();

        if ($found->isEmpty()) {
            $key = 'folder-'.$exportId.'-'.bin2hex(random_bytes(3));

            $created = yield from $this->childResult(new CreateProjectCommand($key, $command->label));

            $project = ProjectResolver::one($created->id)->resolve();

            $found = Option::fromValue($project->createProjectFolder($exportId));
        }

        $folder = $found->get();

        $this->assertNotRemoved($folder, $exportId);
        $folder->retry();
        $folder->validateAgain();

        yield new PrepareProjectFolder($folder->id);
    }

    /**
     * @throws ProjectFolderRefused when the folder was removed
     */
    private function assertNotRemoved(ProjectFolder $folder, string $exportId): void
    {
        if ($folder->isRemoved()) {
            throw ProjectFolderRefused::removed($exportId);
        }
    }
}
