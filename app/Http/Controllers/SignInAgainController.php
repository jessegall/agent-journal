<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\SignInAgain\SignInAgainCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Profiles\SignInAgainRequest;
use App\Http\Responses\PageActionResponses;
use Illuminate\Http\RedirectResponse;

/**
 * Starts signing a saved account in again once the owner confirmed it, and returns to the accounts page.
 */
final readonly class SignInAgainController
{
    #[DispatchesCommand(SignInAgainCommand::class)]
    public function __invoke(SignInAgainRequest $request, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new SignInAgainCommand($request->accountId()));

        return $responses->back();
    }
}
