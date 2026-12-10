<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\CancelSignIn\CancelSignInCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Cancels a sign-in through the bus and returns to the Accounts page.
 *
 * @deprecated
 */
final readonly class CancelSignInController
{
    #[DispatchesCommand(CancelSignInCommand::class)]
    public function __invoke(string $attempt, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new CancelSignInCommand($attempt));

        return $responses->back();
    }
}
