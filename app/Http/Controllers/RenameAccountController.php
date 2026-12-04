<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\RenameAccount\RenameAccountCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Attributes\RefreshesAppContext;
use App\Http\Requests\Profiles\RenameAccountRequest;
use App\Http\Responses\PageActionResponses;
use Illuminate\Http\RedirectResponse;

/**
 * Renames the account through the bus and returns to the Accounts page.
 */
#[RefreshesAppContext]
final readonly class RenameAccountController
{
    #[Dispatches(RenameAccountCommand::class)]
    public function __invoke(
        RenameAccountRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new RenameAccountCommand($request->accountId(), $request->label()));

        return $responses->back();
    }
}
