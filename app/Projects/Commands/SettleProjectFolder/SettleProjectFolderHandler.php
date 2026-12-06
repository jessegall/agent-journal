<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleProjectFolder;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Projects\ProjectFolderResolver;

final readonly class SettleProjectFolderHandler implements CommandHandler
{
    public function handle(SettleProjectFolderCommand $command): void
    {
        $receipt = $command->receipt;
        $folder = ProjectFolderResolver::all($receipt->folderId)->locked()->one()->resolve();

        if ($receipt->identity === null || ! $receipt->capabilities->allowsDirectRead) {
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
}
