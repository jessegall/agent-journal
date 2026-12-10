<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Connections;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Http\Projects\IssuedCommandLine;
use App\Deprecated\Http\Requests\Connections\IssueProjectExportAttemptRequest;
use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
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
