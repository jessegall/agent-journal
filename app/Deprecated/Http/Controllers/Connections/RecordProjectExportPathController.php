<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Connections;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Http\Resolvers\Connections\FolderReportResolver;
use App\Deprecated\Http\Responses\PlainTextResponse;
use App\Deprecated\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use Illuminate\Http\Response;

/**
 * Takes a folder's script's report: the bearer code finds its waiting request, run as the journal for exactly that
 * report, and the terminal is answered in plain words; an unknown, spent or expired code is refused alike.
 *
 * @deprecated
 */
final readonly class RecordProjectExportPathController
{
    #[DispatchesCommand(RecordProjectExportPathCommand::class)]
    public function __invoke(FolderReportResolver $folderReport, JournalCommandDispatcher $dispatchers): Response
    {
        $dispatchers->run('folder report', $folderReport->resolve());

        return new PlainTextResponse("Folder reported. Confirm it on the Projects page.\n");
    }
}
