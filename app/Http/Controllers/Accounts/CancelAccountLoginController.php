<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounts;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\CancelAccountLogin\CancelAccountLoginCommand;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Http\Requests\AccountLoginCancelRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Ends a running sign-in the user left in the Add an account dialog.
 */
#[Policy(AccountLogin::class, Authorize::Delete)]
final readonly class CancelAccountLoginController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Ends the sign-in and goes back.
     */
    public function __invoke(AccountLoginCancelRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new CancelAccountLoginCommand($request->record()->id));

        return $this->redirect->back();
    }
}
