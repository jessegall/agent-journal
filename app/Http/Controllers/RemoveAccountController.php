<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\RemoveAccount\RemoveAccountCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Attributes\RefreshesAppContext;
use App\Http\Responses\PageActionResponses;
use Illuminate\Http\RedirectResponse;

/**
 * Removes a saved account once the owner confirmed it, and returns to the accounts page.
 */
#[RefreshesAppContext]
final readonly class RemoveAccountController
{
    #[Dispatches(RemoveAccountCommand::class)]
    public function __invoke(string $account, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new RemoveAccountCommand($account));

        return $responses->back();
    }
}
