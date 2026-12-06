<?php

declare(strict_types=1);

namespace App\Projects\Jobs;

use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommandDispatcher;
use App\Projects\Commands\SettleProjectFolder\SettleProjectFolderCommand;
use App\Projects\Data\ProjectFolderReceiptData;
use App\Projects\Enums\ProjectFolderOperationType;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\ProjectExportCatalogue;
use App\Projects\Project\ProjectFolderService;
use App\Resolvers\Projects\ProjectFolderResolver;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Prepares a connected folder in the project manager once the change that reserved it commits, and settles it with the
 * receipt; an answer lost on the way is read back from the folder under the same operation.
 */
final class PrepareProjectFolder implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $folderId) {}

    public function handle(
        ProjectFolderService $service,
        ProjectExportCatalogue $exports,
        JournalCommandDispatcher $commands,
    ): void {
        $folder = ProjectFolderResolver::oneById($this->folderId)->resolve();
        $source = $exports->find($folder->export_id)->get()->daemonPath;

        try {
            $receipt = self::operation($service, ProjectFolderOperationType::Prepare, $source, $folder);
        } catch (ProjectFolderReceiptMissing) {
            $receipt = self::operation($service, ProjectFolderOperationType::Inspect, $source, $folder);
        }

        $commands->runAsJournal(
            CommandEntry::DriverWorker,
            'folder preparation',
            new SettleProjectFolderCommand($receipt),
        );
    }

    private static function operation(
        ProjectFolderService $service,
        ProjectFolderOperationType $type,
        string $source,
        ProjectFolder $folder,
    ): ProjectFolderReceiptData {
        return $service->run($type, $source, $folder->operation);
    }
}
