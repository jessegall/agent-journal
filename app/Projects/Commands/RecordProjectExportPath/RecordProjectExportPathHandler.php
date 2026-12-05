<?php

declare(strict_types=1);

namespace App\Projects\Commands\RecordProjectExportPath;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\FolderReportRefused;
use App\Projects\Models\ProjectExportAttempt;

final readonly class RecordProjectExportPathHandler implements CommandHandler
{
    /**
     * @throws FolderReportRefused when no live request waits for the code
     */
    public function handle(RecordProjectExportPathCommand $command): void
    {
        $attempt = ProjectExportAttempt::findWaitingByDigest($command->codeDigest);

        if ($attempt === null) {
            throw FolderReportRefused::codeUnknown();
        }

        $attempt->recordPath($command->path, $command->hostMachineName, $command->folderKeyDigest);
    }
}
