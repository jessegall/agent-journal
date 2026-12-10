<?php

declare(strict_types=1);

namespace App\Projects\Commands\RecordProjectExportPath;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\FolderReportRefused;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Lock;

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
