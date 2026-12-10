<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Profiles\StartSignInRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Starts or rejoins a sign-in through the bus and returns to the Accounts page.
 *
 * @deprecated
 */
final readonly class StartSignInController
{
    #[DispatchesCommand(StartSignInCommand::class)]
    public function __invoke(
        StartSignInRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new StartSignInCommand(
            $request->driver(),
            $request->signInMethod(),
        ));

        return $responses->back();
    }
}
