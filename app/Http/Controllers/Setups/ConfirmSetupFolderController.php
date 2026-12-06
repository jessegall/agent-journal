<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Setups\SetupActionRequest;
use App\Http\Responses\PageActionResponses;
use App\Setups\Commands\ConfirmSetupFolder\ConfirmSetupFolderCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Connects the folder the owner's machine reported and opens the step the setup goes on to.
 */
final readonly class ConfirmSetupFolderController
{
    #[DispatchesCommand(ConfirmSetupFolderCommand::class)]
    public function __invoke(
        string $run,
        SetupActionRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new ConfirmSetupFolderCommand($run, $request->revision()));

        return $responses->to(route('setups.show', ['run' => $run]));
    }
}
