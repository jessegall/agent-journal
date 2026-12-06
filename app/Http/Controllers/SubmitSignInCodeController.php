<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\SubmitSignInCode\SubmitSignInCodeCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Profiles\SubmitSignInCodeRequest;
use App\Http\Responses\PageActionResponses;
use Illuminate\Http\RedirectResponse;

/**
 * Passes the code the owner typed to the running sign-in through the bus.
 */
final readonly class SubmitSignInCodeController
{
    #[DispatchesCommand(SubmitSignInCodeCommand::class)]
    public function __invoke(
        SubmitSignInCodeRequest $request,
        string $attempt,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new SubmitSignInCodeCommand($attempt, $request->toData()->code));

        return $responses->back();
    }
}
