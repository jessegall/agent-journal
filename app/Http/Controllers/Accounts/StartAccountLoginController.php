<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Http\Requests\StartAccountLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Starts a provider login for the viewer and goes back to the dialog that follows it.
 */
final readonly class StartAccountLoginController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Starts the login and goes back.
     */
    public function __invoke(StartAccountLoginRequest $request): RedirectResponse
    {
        $data = $request->login();
        $authenticatedActorId = $this->current->actor()->getKey();
        $this->commands->dispatch(new StartAccountLoginCommand($authenticatedActorId, $data));

        return $this->redirect->back();
    }
}
