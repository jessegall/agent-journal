<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Attributes\RefreshesAppContext;
use App\Http\Requests\Profiles\StartSignInRequest;
use App\Http\Responses\PageActionResponses;
use Illuminate\Http\RedirectResponse;

/**
 * Starts or rejoins a sign-in through the bus and returns to the Accounts page.
 */
#[RefreshesAppContext]
final readonly class StartSignInController
{
    #[Dispatches(StartSignInCommand::class)]
    public function __invoke(
        StartSignInRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new StartSignInCommand(
            $request->driver(),
            $request->signInMethod(),
        ));

        return $responses->back();
    }
}
