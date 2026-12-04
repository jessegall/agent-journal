<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\CancelSignIn\CancelSignInCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Attributes\RefreshesAppContext;
use App\Http\Responses\PageActionResponses;
use Illuminate\Http\RedirectResponse;

/**
 * Cancels a sign-in through the bus and returns to the Accounts page.
 */
#[RefreshesAppContext]
final readonly class CancelSignInController
{
    #[Dispatches(CancelSignInCommand::class)]
    public function __invoke(string $attempt, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new CancelSignInCommand($attempt));

        return $responses->back();
    }
}
