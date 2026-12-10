<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Handover\OneTimeCode;
use App\Http\Projects\IssuedCommandLine;
use App\Http\Requests\Connections\IssueProjectExportAttemptRequest;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use Illuminate\Http\JsonResponse;

/**
 * Issues the owner's line to add a folder by its script, over its own no-store request: the line holds a one-time
 * code the journal keeps only a digest of, so no page prop, history entry or receipt ever holds the code.
 *
 * @deprecated
 */
final readonly class IssueProjectExportAttemptController
{
    #[DispatchesCommand(IssueProjectExportAttemptCommand::class)]
    public function __invoke(
        IssueProjectExportAttemptRequest $request,
        CommandBus $commands,
        OneTimeCode $codes,
        IssuedCommandLine $commandLine,
    ): JsonResponse {
        $code = $codes->make();
        $digest = $codes->digestOf($code);
        $attempt = $commands->run(new IssueProjectExportAttemptCommand($digest, $request->folderName()))->get();

        return $commandLine->responseFor($code, $attempt->id);
    }
}
