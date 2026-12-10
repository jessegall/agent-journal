<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Setups\SetupActionRequest;
use App\Http\Responses\PageActionResponder;
use App\Setups\Commands\ChooseSetupAction\ChooseSetupActionCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Makes the owner's choice on the step their setup run is at, then shows the step it leads to.
 *
 * @deprecated
 */
final readonly class ChooseSetupActionController
{
    #[DispatchesCommand(ChooseSetupActionCommand::class)]
    public function __invoke(
        string $run,
        string $choice,
        SetupActionRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new ChooseSetupActionCommand($run, $request->revision(), $choice));

        return $responses->to(route('setups.show', ['run' => $run]));
    }
}
