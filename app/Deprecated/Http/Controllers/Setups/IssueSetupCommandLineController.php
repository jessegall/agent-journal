<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Setups;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Http\Projects\IssuedCommandLine;
use App\Deprecated\Http\Requests\Setups\SetupActionRequest;
use App\Deprecated\Setups\Commands\IssueSetupCommandLine\IssueSetupCommandLineCommand;
use Illuminate\Http\JsonResponse;

/**
 * Hands the setup page its one-time command over a request of its own, never a page visit, so no prop or history
 * entry holds the code; the run then waits on the folder it reports.
 *
 * @deprecated
 */
final readonly class IssueSetupCommandLineController
{
    #[DispatchesCommand(IssueSetupCommandLineCommand::class)]
    public function __invoke(
        string $run,
        SetupActionRequest $request,
        CommandBus $commands,
        OneTimeCode $codes,
        IssuedCommandLine $commandLine,
    ): JsonResponse {
        $code = $codes->make();
        $digest = $codes->digestOf($code);
        $attempt = $commands->run(new IssueSetupCommandLineCommand($run, $request->revision(), $digest))->get();

        return $commandLine->responseFor($code, $attempt->id);
    }
}
