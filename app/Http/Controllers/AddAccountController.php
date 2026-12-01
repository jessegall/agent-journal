<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\AddAccount\AddAccountCommand;
use App\Attributes\Web\RefreshesAppContext;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Profiles\AddAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Adds an account with its login through the bus and returns to the Accounts page.
 */
#[RefreshesAppContext]
final readonly class AddAccountController
{
    #[Dispatches(AddAccountCommand::class)]
    public function __invoke(AddAccountRequest $request, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new AddAccountCommand($request->driver(), $request->label(), $request->login()));

        return $redirect->back(303);
    }
}
