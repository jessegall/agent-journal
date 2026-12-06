<?php

declare(strict_types=1);

namespace App\Projects\Commands\RecordProjectExportPath;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\FolderReportRefused;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Locked;

final readonly class RecordProjectExportPathHandler implements CommandHandler
{
    /**
     * @param  ProjectExportAttemptResolver<ProjectExportAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ProjectExportAttemptResolver $attempt,

    ) {}

    /**
     * @throws FolderReportRefused when no live request waits for the code
     */
    public function handle(RecordProjectExportPathCommand $command): void
    {
        $attempt = $this->attempt->waitingByDigest($command->codeDigest)->resolveOrThrow(FolderReportRefused::codeUnknown());

        $attempt->recordPath($command->path, $command->hostMachineName, $command->folderKeyDigest);
    }
}
