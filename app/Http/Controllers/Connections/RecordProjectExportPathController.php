<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Http\Requests\Connections\RecordProjectExportPathRequest;
use App\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Support\Handover\OneTimeCode;
use Illuminate\Http\Response;
/**
 * Takes a folder's script's report: the bearer code finds its waiting request, run as the journal for exactly that
 * report, and the terminal is answered in plain words; an unknown, spent or expired code is refused alike.
 */
use SensitiveParameter;

final readonly class RecordProjectExportPathController
{
    #[Dispatches(RecordProjectExportPathCommand::class)]
    public function __invoke(
        RecordProjectExportPathRequest $request,
        JournalCommands $dispatchers,
        OneTimeCode $codes,
    ): Response {
        $digest = $codes->digestOf($request->code());
        $keyDigest = $this->keyDigestOf($request->folderKey(), $codes);
        $report = new RecordProjectExportPathCommand($digest, $request->path(), $request->hostMachineName(), $keyDigest);

        try {
            $dispatchers->runAsJournal(CommandEntry::FolderReport, 'folder report', $report);
        } catch (ProjectFolderRefused) {
            return $this->plainResponse("This link command no longer works: copy a new one from the Projects page.\n", 401);
        }

        return $this->plainResponse("Folder reported. Confirm it on the Projects page.\n", 200);
    }

    /**
     * The folder key is kept only as its keyed digest, as the line's code is.
     */
    private function keyDigestOf(#[SensitiveParameter] string|null $folderKey, OneTimeCode $codes): string|null
    {
        if ($folderKey === null) {
            return null;
        }

        return $codes->digestOf($folderKey);
    }

    private function plainResponse(string $text, int $status): Response
    {
        return new Response($text, $status, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}
