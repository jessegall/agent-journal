<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Setups\SetupActionRequest;
use App\Http\Responses\PageActionResponses;
use App\Setups\Commands\DismissSetup\DismissSetupCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Sets the owner's setup run aside and returns to the journal.
 */
final readonly class DismissSetupController
{
    #[DispatchesCommand(DismissSetupCommand::class)]
    public function __invoke(
        string $run,
        SetupActionRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new DismissSetupCommand($run, $request->revision()));

        return $responses->to(route('home'));
    }
}
