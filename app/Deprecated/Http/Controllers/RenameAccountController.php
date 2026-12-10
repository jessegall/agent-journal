<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Accounts\Commands\RenameAccount\RenameAccountCommand;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Profiles\RenameAccountRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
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
