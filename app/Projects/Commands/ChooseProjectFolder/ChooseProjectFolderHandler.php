<?php

declare(strict_types=1);

namespace App\Projects\Commands\ChooseProjectFolder;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\RequestProjectExport\RequestProjectExportCommand;
use App\Projects\Project\ConnectFoundFolder;
use App\Projects\Project\ProjectExportCatalogue;
use Generator;
use Illuminate\Contracts\Bus\Dispatcher;

#[AtomicChildren('The folder is asked for and its connection queued in one go.')]
final readonly class ChooseProjectFolderHandler implements CommandHandler
{
    public function __construct(private ProjectExportCatalogue $exports, private Dispatcher $jobs) {}

    /**
     * @return Generator<int, RequestProjectExportCommand, null, string>
     */
    public function handle(ChooseProjectFolderCommand $command): Generator
    {
        $exportId = $this->exports->freeIdFor($command->path);
        $label = basename($command->path);

        yield new RequestProjectExportCommand($exportId, $command->path);

        $this->jobs->dispatch(new ConnectFoundFolder($exportId, $label));

        return $exportId;
    }
}
