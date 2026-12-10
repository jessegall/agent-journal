<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\RenameAccount\RenameAccountCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Profiles\RenameAccountRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Renames the account through the bus and returns to the Accounts page.
 *
 * @deprecated
 */
final readonly class RenameAccountController
{
    #[DispatchesCommand(RenameAccountCommand::class)]
    public function __invoke(
        RenameAccountRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new RenameAccountCommand($request->accountId(), $request->label()));

        return $responses->back();
    }
}
