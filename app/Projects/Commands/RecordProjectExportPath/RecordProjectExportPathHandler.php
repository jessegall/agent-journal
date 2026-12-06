<?php

declare(strict_types=1);

namespace App\Projects\Commands\RecordProjectExportPath;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\FolderReportRefused;
use App\Resolvers\Projects\ProjectExportAttemptResolver;

final readonly class RecordProjectExportPathHandler implements CommandHandler
{
    /**
     * @throws FolderReportRefused when no live request waits for the code
     */
    public function handle(RecordProjectExportPathCommand $command): void
    {
        $attempt = ProjectExportAttemptResolver::waitingByDigest($command->codeDigest)->locked()->optional()->resolve()->getOrElse(null);

        if ($attempt === null) {
            throw FolderReportRefused::codeUnknown();
        }

        $attempt->recordPath($command->path, $command->hostMachineName, $command->folderKeyDigest);
    }
}
