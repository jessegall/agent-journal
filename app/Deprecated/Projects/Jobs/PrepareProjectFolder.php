<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Jobs;

use App\Deprecated\Bus\JournalCommandDispatcher;
use App\Deprecated\Projects\Commands\SettleProjectFolder\SettleProjectFolderCommand;
use App\Deprecated\Projects\Data\ProjectFolderReceiptData;
use App\Deprecated\Projects\Enums\ProjectFolderOperationType;
use App\Deprecated\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;
use App\Deprecated\Projects\Project\ProjectFolderService;
use App\Deprecated\Resolvers\Projects\ProjectFolderResolver;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Prepares a connected folder in the project manager once the change that reserved it commits, and settles it with the
 * receipt; an answer lost on the way is read back from the folder under the same operation.
 *
 * @deprecated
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
        $folder = ProjectFolderResolver::one($this->folderId)->resolve();
        $source = $exports->find($folder->export_id)->get()->daemonPath;

        try {
            $receipt = self::operation($service, ProjectFolderOperationType::Prepare, $source, $folder);
        } catch (ProjectFolderReceiptMissing) {
            $receipt = self::operation($service, ProjectFolderOperationType::Inspect, $source, $folder);
        }

        $commands->run('folder preparation', new SettleProjectFolderCommand($receipt));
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
