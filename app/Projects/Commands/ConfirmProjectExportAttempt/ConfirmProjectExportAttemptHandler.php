<?php

declare(strict_types=1);

namespace App\Projects\Commands\ConfirmProjectExportAttempt;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\AskProjectExport\AskProjectExportCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectExportAttempt;
use App\Projects\Project\ProjectExportCatalogue;
use Generator;

#[AtomicChildren('The folder is asked for in the transaction that confirms its request.')]
final readonly class ConfirmProjectExportAttemptHandler implements CommandHandler
{
    public function __construct(private ProjectExportCatalogue $exports) {}

    /**
     * @return Generator<int, AskProjectExportCommand, mixed, null>
     *
     * @throws ProjectFolderRefused when the request ended or reported nothing
     */
    public function handle(ConfirmProjectExportAttemptCommand $command): Generator
    {
        $attempt = ProjectExportAttempt::findLockedOfActor($command->attemptId)
            ?? throw ProjectFolderRefused::attemptEnded();

        $path = (string) $attempt->reported_path;
        $exportId = $this->exports->freeIdFor($path);

        yield new AskProjectExportCommand($exportId, $path);

        $attempt->confirm($exportId);

        return null;
    }
}
