<?php

declare(strict_types=1);

namespace App\Projects\Jobs;

use App\Bus\JournalCommandDispatcher;
use App\Bus\Routines\Exceptions\RoutineActionWaiting;
use App\Projects\Commands\SettleProjectFolder\SettleProjectFolderCommand;
use App\Projects\Data\ProjectFolderReceiptData;
use App\Projects\Enums\ProjectFolderOperationType;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\Routines\ProjectCommandService;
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

    private const int RECHECK_SECONDS = 5;

    public function __construct(public readonly string $folderId) {}

    public function handle(ProjectCommandService $projectCommands, JournalCommandDispatcher $commands): void
    {
        $folder = ProjectFolderResolver::one($this->folderId)->resolve();

        try {
            $receipt = self::receiptOf($projectCommands, $folder);
        } catch (RoutineActionWaiting) {
            $this->release(self::RECHECK_SECONDS);

            return;
        }

        $commands->run(new SettleProjectFolderCommand($receipt));
    }

    /**
     * The receipt of preparing the folder, or of inspecting it when preparing printed none.
     *
     * @throws RoutineActionWaiting while the manager still runs
     */
    private static function receiptOf(ProjectCommandService $projectCommands, ProjectFolder $folder): ProjectFolderReceiptData
    {
        try {
            return $projectCommands->folderReceipt($folder, ProjectFolderOperationType::Prepare);
        } catch (ProjectFolderReceiptMissing) {
            return $projectCommands->folderReceipt($folder, ProjectFolderOperationType::Inspect);
        }
    }
}
