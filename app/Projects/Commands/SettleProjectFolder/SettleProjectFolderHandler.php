<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleProjectFolder;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Projects\Data\ProjectFolderReceiptData;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

#[RunContext(CommandEntry::DriverWorker, 'folder preparation')]
final readonly class SettleProjectFolderHandler implements CommandHandler
{
    /**
     * @param  ProjectFolderResolver<ProjectFolder>  $folder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('receipt.folderId'), Lock]
        private ProjectFolderResolver $folder,

    ) {}

    public function handle(SettleProjectFolderCommand $command): void
    {
        $receipt = $command->receipt;

        $folder = $this->folder->resolve();

        if ($this->hasNoReadableFolder($receipt)) {
            $folder->fail($receipt->operationId, $receipt->generation, $receipt->diagnostic ?? 'direct_read_refused');

            return;
        }

        $writeDiagnostic = $receipt->capabilities->allowsDirectWrite
            ? null
            : $receipt->writeDiagnostic ?? 'direct_write_refused';
        $worktreeDiagnostic = $receipt->capabilities->allowsLinkedRead
            ? null
            : $receipt->worktreeDiagnostic ?? 'worktrees_refused';

        $folder->verify(
            $receipt->operationId,
            $receipt->generation,
            $receipt->identity,
            $writeDiagnostic,
            $worktreeDiagnostic,
        );
    }

    private function hasNoReadableFolder(ProjectFolderReceiptData $receipt): bool
    {
        return $receipt->identity === null || ! $receipt->capabilities->allowsDirectRead;
    }
}
