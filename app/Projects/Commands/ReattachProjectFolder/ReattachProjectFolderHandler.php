<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReattachProjectFolder;

use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Projects\Jobs\PrepareProjectFolder;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Reattaches the target project's folder and prepares it again.
 *
 * @deprecated
 */
final readonly class ReattachProjectFolderHandler implements CommandHandler
{
    /**
     * @param  ProjectFolderResolver<ProjectFolder>  $folder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProjectFolderResolver $folder,

    ) {}

    /** @return Generator<int, AfterCommit, mixed, void> */
    public function handle(ReattachProjectFolderCommand $command): Generator
    {
        $folder = $this->folder->inProject($command->owner())->resolve();

        $folder->reattach();

        yield new PrepareProjectFolder($folder->id);
    }
}
