<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Setups;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Setups\SetupActionRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Setups\Commands\OpenSetup\OpenSetupCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Opens a setup run the owner continues or starts again, then shows its step.
 *
 * @deprecated
 */
final readonly class OpenSetupController
{
    #[DispatchesCommand(OpenSetupCommand::class)]
    public function __invoke(
        string $run,
        SetupActionRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new OpenSetupCommand($run, $request->revision()));

        return $responses->to(route('setups.show', ['run' => $run]));
    }
}
