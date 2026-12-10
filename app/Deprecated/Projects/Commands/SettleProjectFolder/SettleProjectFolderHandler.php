<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\SettleProjectFolder;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Data\ProjectFolderReceiptData;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Resolvers\Projects\ProjectFolderResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Projects\Commands\SettleProjectFolder\SettleProjectFolderCommand;

/**
 * @deprecated
 */
final readonly class SettleProjectFolderHandler implements CommandHandler
{
    /**
     * @param  ProjectFolderResolver<ProjectFolder>  $folder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProjectFolderResolver $folder,

    ) {}

    public function handle(SettleProjectFolderCommand $command): void
    {
        $receipt = $command->receipt;

        $folder = $this->folder->byId($command->receipt->folderId)->resolve();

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
