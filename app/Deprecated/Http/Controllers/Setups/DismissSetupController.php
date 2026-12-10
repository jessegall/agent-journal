<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Setups;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Setups\SetupActionRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Setups\Commands\DismissSetup\DismissSetupCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Sets the owner's setup run aside and returns to the journal.
 *
 * @deprecated
 */
final readonly class DismissSetupController
{
    #[DispatchesCommand(DismissSetupCommand::class)]
    public function __invoke(
        string $run,
        SetupActionRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new DismissSetupCommand($run, $request->revision()));

        return $responses->to(route('home'));
    }
}
