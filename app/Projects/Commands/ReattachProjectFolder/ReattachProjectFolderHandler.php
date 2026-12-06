<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReattachProjectFolder;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Jobs\PrepareProjectFolder;
use App\Resolvers\Projects\ProjectFolderResolver;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class ReattachProjectFolderHandler implements CommandHandler
{
    public function __construct(private Dispatcher $jobs) {}

    public function handle(ReattachProjectFolderCommand $command): void
    {
        $folder = ProjectFolderResolver::ofProject($command->projectId)->locked()->one()->resolve();

        $folder->reattach();
        $this->jobs->dispatch(new PrepareProjectFolder($folder->id));
    }
}
