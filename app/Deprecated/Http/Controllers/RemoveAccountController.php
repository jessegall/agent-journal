<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Accounts\Commands\RemoveAccount\RemoveAccountCommand;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Removes a saved account once the owner confirmed it, and returns to the accounts page.
 *
 * @deprecated
 */
final readonly class RemoveAccountController
{
    #[DispatchesCommand(RemoveAccountCommand::class)]
    public function __invoke(string $account, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new RemoveAccountCommand($account));

        return $responses->back();
    }
}
