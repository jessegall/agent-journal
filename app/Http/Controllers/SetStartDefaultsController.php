<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\SetStartDefaults\SetStartDefaultsCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Profiles\SetStartDefaultsRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Sets what new agents start with on one account through the bus and returns to the Accounts page.
 *
 * @deprecated
 */
final readonly class SetStartDefaultsController
{
    #[DispatchesCommand(SetStartDefaultsCommand::class)]
    public function __invoke(
        SetStartDefaultsRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new SetStartDefaultsCommand(
            $request->accountId(),
            $request->model(),
            $request->effort(),
            $request->isDefault(),
        ));

        return $responses->back();
    }
}
