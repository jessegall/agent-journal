<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Http\Requests\Connections\RecordProjectExportPathRequest;
use App\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Support\FolderReportCode;
use Illuminate\Http\Response;

/**
 * Takes a folder's script's report: the bearer code finds its waiting request, run as the journal for exactly that
 * report, and the terminal is answered in plain words; an unknown, spent or expired code is refused alike.
 */
final readonly class RecordProjectExportPathController
{
    #[Dispatches(RecordProjectExportPathCommand::class)]
    public function __invoke(
        RecordProjectExportPathRequest $request,
        JournalCommands $dispatchers,
        FolderReportCode $codes,
    ): Response {
        $digest = $codes->digestOf($request->code());
        $report = new RecordProjectExportPathCommand($digest, $request->path(), $request->hostMachineName());

        try {
            $dispatchers->runAsJournal(CommandEntry::FolderReport, 'folder report', $report);
        } catch (ProjectFolderRefused) {
            return $this->plainResponse("This line is no longer valid: return to Projects and get a new line.\n", 401);
        }

        return $this->plainResponse("Folder reported. Confirm it on the Projects page.\n", 200);
    }

    private function plainResponse(string $text, int $status): Response
    {
        return new Response($text, $status, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}
