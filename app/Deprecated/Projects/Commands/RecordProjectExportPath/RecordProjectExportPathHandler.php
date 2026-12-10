<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\RecordProjectExportPath;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Exceptions\FolderReportRefused;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;

/**
 * @deprecated
 */
final readonly class RecordProjectExportPathHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<ProjectExportAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProjectExportAttemptResolver $attempt,

    ) {}

    /**
     * @throws FolderReportRefused when no live request waits for the code
     */
    public function handle(RecordProjectExportPathCommand $command): void
    {
        if (! $this->attempt->waitingOnCodeOfAnyActor($command->codeDigest)->exists()) {
            throw FolderReportRefused::codeUnknown();
        }

        $attempt = $this->attempt->waitingOnCodeOfAnyActor($command->codeDigest)->resolve();

        $attempt->recordPath($command->path, $command->hostMachineName, $command->folderKeyDigest);
    }
}
