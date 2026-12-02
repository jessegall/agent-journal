<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReattachProjectFolder;

use App\Bus\Contracts\CommandHandler;
use App\Models\Projects\ProjectFolder;
use App\Projects\Jobs\PrepareProjectFolder;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class ReattachProjectFolderHandler implements CommandHandler
{
    public function __construct(private Dispatcher $jobs) {}

    public function handle(ReattachProjectFolderCommand $command): void
    {
        $folder = ProjectFolder::findLockedOfProject($command->projectId);

        $folder->reattach();
        $this->jobs->dispatch(new PrepareProjectFolder($folder->id));
    }
}
