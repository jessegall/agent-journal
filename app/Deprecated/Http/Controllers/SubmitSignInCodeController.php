<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Profiles\SubmitSignInCodeRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Passes the code the owner typed to the running sign-in through the bus.
 *
 * @deprecated
 */
final readonly class SubmitSignInCodeController
{
    #[DispatchesCommand(SubmitSignInCodeCommand::class)]
    public function __invoke(
        SubmitSignInCodeRequest $request,
        string $attempt,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new SubmitSignInCodeCommand($attempt, $request->toData()->code));

        return $responses->back();
    }
}
