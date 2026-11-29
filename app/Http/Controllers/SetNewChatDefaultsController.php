<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Accounts\Commands\SetNewChatDefaults\SetNewChatDefaultsCommand;
use App\Attributes\Web\RefreshesAppContext;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Profiles\SetNewChatDefaultsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Sets what new chats start with on one account through the bus and returns to the Accounts page.
 */
#[RefreshesAppContext]
final readonly class SetNewChatDefaultsController
{
    #[Dispatches(SetNewChatDefaultsCommand::class)]
    public function __invoke(
        SetNewChatDefaultsRequest $request,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $commands->run(new SetNewChatDefaultsCommand(
            $request->accountId(),
            $request->isDefault(),
            $request->model(),
            $request->effort(),
        ));

        return $redirect->back(303);
    }
}
