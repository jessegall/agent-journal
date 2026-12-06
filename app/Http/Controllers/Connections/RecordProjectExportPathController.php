<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Http\Resolvers\Connections\FolderReportResolver;
use App\Http\Responses\PlainTextResponse;
use App\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use Illuminate\Http\Response;

/**
 * Takes a folder's script's report: the bearer code finds its waiting request, run as the journal for exactly that
 * report, and the terminal is answered in plain words; an unknown, spent or expired code is refused alike.
 */
final readonly class RecordProjectExportPathController
{
    #[DispatchesCommand(RecordProjectExportPathCommand::class)]
    public function __invoke(FolderReportResolver $folderReport, JournalCommandDispatcher $dispatchers): Response
    {
        $dispatchers->runAsJournal(CommandEntry::FolderReport, 'folder report', $folderReport->resolve());

        return new PlainTextResponse("Folder reported. Confirm it on the Projects page.\n");
    }
}
