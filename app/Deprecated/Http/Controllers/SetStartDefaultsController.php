<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Accounts\Commands\SetStartDefaults\SetStartDefaultsCommand;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Profiles\SetStartDefaultsRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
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
