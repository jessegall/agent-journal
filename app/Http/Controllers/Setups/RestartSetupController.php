<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Setups\SetupActionRequest;
use App\Http\Responses\PageActionResponder;
use App\Setups\Commands\RestartSetup\RestartSetupCommand;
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
