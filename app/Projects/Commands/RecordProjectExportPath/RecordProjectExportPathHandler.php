<?php

declare(strict_types=1);

namespace App\Projects\Commands\RecordProjectExportPath;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Projects\Exceptions\FolderReportRefused;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Resolvers\Projects\Scopes\WaitingCodeScope;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

// ----------[ Scopes ]----------

#[Scoped(ProjectExportAttempt::class, [new WaitingCodeScope('codeDigest')])]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::FolderReport, 'folder report')]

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
        if (! $this->attempt->exists()) {
            throw FolderReportRefused::codeUnknown();
        }

        $attempt = $this->attempt->resolve();

        $attempt->recordPath($command->path, $command->hostMachineName, $command->folderKeyDigest);
    }
}
