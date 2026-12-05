<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Http\Resolvers\Connections\FolderReportResolver;
use App\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use Illuminate\Http\Response;

/**
 * Takes a folder's script's report: the bearer code finds its waiting request, run as the journal for exactly that
 * report, and the terminal is answered in plain words; an unknown, spent or expired code is refused alike.
 */
final readonly class RecordProjectExportPathController
{
    #[Dispatches(RecordProjectExportPathCommand::class)]
    public function __invoke(FolderReportResolver $folderReport, JournalCommands $dispatchers): Response
    {
        $report = $folderReport->resolve();

        try {
            $dispatchers->runAsJournal(CommandEntry::FolderReport, 'folder report', $report);
        } catch (ProjectFolderRefused) {
            return $this->plainResponse("This link command no longer works: copy a new one from the Projects page.\n", 401);
        }

        return $this->plainResponse("Folder reported. Confirm it on the Projects page.\n", 200);
    }

    private function plainResponse(string $text, int $status): Response
    {
        return new Response($text, $status, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}
