<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\SetStartDefaults\SetStartDefaultsCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Attributes\RefreshesAppContext;
use App\Http\Requests\Profiles\SetStartDefaultsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Sets what new agents start with on one account through the bus and returns to the Accounts page.
 */
#[RefreshesAppContext]
final readonly class SetStartDefaultsController
{
    #[Dispatches(SetStartDefaultsCommand::class)]
    public function __invoke(
        SetStartDefaultsRequest $request,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $commands->run(new SetStartDefaultsCommand(
            $request->accountId(),
            $request->model(),
            $request->effort(),
            $request->isDefault(),
        ));

        return $redirect->back(303);
    }
}
