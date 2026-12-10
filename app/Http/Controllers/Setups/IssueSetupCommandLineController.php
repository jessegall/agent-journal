<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Handover\OneTimeCode;
use App\Http\Projects\IssuedCommandLine;
use App\Http\Requests\Setups\SetupActionRequest;
use App\Setups\Commands\IssueSetupCommandLine\IssueSetupCommandLineCommand;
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
