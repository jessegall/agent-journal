<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Connections\IssueProjectExportAttemptRequest;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Projects\Models\ProjectExportAttempt;
use App\Projects\Support\FolderReportCode;
use App\Projects\Support\FolderReportLine;
use App\Projects\Support\MachineMark;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\JsonResponse;

/**
 * Issues the owner's line to add a folder by its script, over its own no-store request: the line holds a one-time
 * code the journal keeps only a digest of, so no page prop, history entry or receipt ever holds the code.
 */
final readonly class IssueProjectExportAttemptController
{
    #[Dispatches(IssueProjectExportAttemptCommand::class)]
    public function __invoke(
        IssueProjectExportAttemptRequest $request,
        CommandBus $commands,
        FolderReportCode $codes,
        MachineMark $mark,
        UrlGenerator $urls,
    ): JsonResponse {
        $code = $codes->make();
        $digest = $codes->digestOf($code);
        $attemptId = $commands->run(new IssueProjectExportAttemptCommand($digest, $request->folderName()));
        $reportAddress = $urls->route('connections.projects.folder-reports');
        $expiresAt = CarbonImmutable::now()->addMinutes(ProjectExportAttempt::MINUTE_LIMIT)->toIso8601String();
        $codeLine = FolderReportLine::for($mark->guard(), $code, $reportAddress);

        return new JsonResponse(
            ['attemptId' => $attemptId, 'codeLine' => $codeLine, 'expiresAt' => $expiresAt],
            headers: ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache'],
        );
    }
}
