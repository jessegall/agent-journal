<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReattachProjectFolder;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Jobs\PrepareProjectFolder;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class ReattachProjectFolderHandler implements CommandHandler
{
    public function __construct(
        private Dispatcher $jobs,
        #[Resolver(lock: true)]
        private ProjectFolderResolver $projectFolderResolver,
    ) {}

    public function handle(ReattachProjectFolderCommand $command): void
    {
        $folder = $this->projectFolderResolver->forProject($command->projectId)->one()->resolve();

        $folder->reattach();
        $this->jobs->dispatch(new PrepareProjectFolder($folder->id));
    }
}
