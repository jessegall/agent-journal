<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Setups\SetupActionRequest;
use App\Http\Responses\PageActionResponder;
use App\Setups\Commands\CompleteSetup\CompleteSetupCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Finishes the owner's setup and returns to the journal.
 *
 * @deprecated
 */
final readonly class CompleteSetupController
{
    #[DispatchesCommand(CompleteSetupCommand::class)]
    public function __invoke(
        string $run,
        SetupActionRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new CompleteSetupCommand($run, $request->revision()));

        return $responses->to(route('home'));
    }
}
