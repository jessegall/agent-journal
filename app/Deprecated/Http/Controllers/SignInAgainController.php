<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Accounts\Commands\SignInAgain\SignInAgainCommand;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Profiles\SignInAgainRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Starts signing a saved account in again once the owner confirmed it, and returns to the accounts page.
 *
 * @deprecated
 */
final readonly class SignInAgainController
{
    #[DispatchesCommand(SignInAgainCommand::class)]
    public function __invoke(SignInAgainRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new SignInAgainCommand($request->accountId()));

        return $responses->back();
    }
}
