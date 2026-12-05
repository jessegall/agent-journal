<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Setups\SetupActionRequest;
use App\Http\Resolvers\Connections\ConfirmedFolderPathResolver;
use App\Http\Responses\PageActionResponses;
use App\Installation\Contracts\AppContext;
use App\Setups\Commands\ChooseSetupFolder\ChooseSetupFolderCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Connects the folder of this machine the owner confirmed from the setup's folder step, and opens the step after it.
 */
final readonly class ChooseSetupFolderController
{
    #[Dispatches(ChooseSetupFolderCommand::class)]
    public function __invoke(
        string $run,
        SetupActionRequest $request,
        ConfirmedFolderPathResolver $folderPath,
        AppContext $installation,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        abort_if($installation->isHosted(), 403);

        $commands->run(new ChooseSetupFolderCommand($run, $request->revision(), $folderPath->resolve()));

        return $responses->to(route('setups.show', ['run' => $run]));
    }
}
