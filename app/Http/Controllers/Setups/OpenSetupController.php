<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Setups\SetupActionRequest;
use App\Http\Responses\PageActionResponses;
use App\Setups\Commands\OpenSetup\OpenSetupCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Opens a setup run the owner continues or starts again, then shows its step.
 */
final readonly class OpenSetupController
{
    #[DispatchesCommand(OpenSetupCommand::class)]
    public function __invoke(
        string $run,
        SetupActionRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new OpenSetupCommand($run, $request->revision()));

        return $responses->to(route('setups.show', ['run' => $run]));
    }
}
