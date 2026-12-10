<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Setups;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Setups\SetupActionRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Setups\Commands\RestartSetup\RestartSetupCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Starts the owner's setup over, then shows its first step.
 *
 * @deprecated
 */
final readonly class RestartSetupController
{
    #[DispatchesCommand(RestartSetupCommand::class)]
    public function __invoke(
        string $run,
        SetupActionRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new RestartSetupCommand($run, $request->revision()));

        return $responses->to(route('setups.show', ['run' => $run]));
    }
}
