<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Accounts\Commands\CancelSignIn\CancelSignInCommand;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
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
