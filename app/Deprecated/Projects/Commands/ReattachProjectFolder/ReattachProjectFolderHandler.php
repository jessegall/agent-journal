<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\ReattachProjectFolder;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Projects\Jobs\PrepareProjectFolder;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Resolvers\Projects\ProjectFolderResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Projects\Commands\ReattachProjectFolder\ReattachProjectFolderCommand;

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
