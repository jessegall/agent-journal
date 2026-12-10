<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Profiles\StartSignInRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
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
