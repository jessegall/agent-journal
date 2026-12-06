<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReattachProjectFolder;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Jobs\PrepareProjectFolder;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\ProjectTargetScope;
use Illuminate\Contracts\Bus\Dispatcher;

// ----------[ Resolver Scopes ]----------

#[Scoped(ProjectFolder::class, [
    ProjectTargetScope::class,
])]

// ----------[ Class ]----------

/**
 * Reattaches the target project's folder and prepares it again.
 */
final readonly class ReattachProjectFolderHandler implements CommandHandler
{
    /**
     * @param  ProjectFolderResolver<ProjectFolder>  $folder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private ProjectFolderResolver $folder,

        // ----------[ Dependencies ]----------

        private Dispatcher $jobs,

    ) {}

    public function handle(ReattachProjectFolderCommand $command): void
    {
        $folder = $this->folder->resolve();

        $folder->reattach();
        $this->jobs->dispatch(new PrepareProjectFolder($folder->id));
    }
}
