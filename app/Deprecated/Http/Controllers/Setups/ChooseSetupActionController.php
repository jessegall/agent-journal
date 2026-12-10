<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Setups;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Setups\SetupActionRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Setups\Commands\ChooseSetupAction\ChooseSetupActionCommand;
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
