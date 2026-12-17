<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Integrations\Commands\RenewIntegrationAccount\RenewIntegrationAccountCommand;
use Domain\Integrations\Http\Requests\RenewIntegrationAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class RenewIntegrationAccountController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Approves the account's reads with the fresh token and opens the account.
     */
    public function __invoke(RenewIntegrationAccountRequest $request): RedirectResponse
    {
        $accountId = $request->recordId();

        $this->commands->dispatch(new RenewIntegrationAccountCommand($accountId, $request->approval()));

        return $this->redirect->route('integrations.show', $accountId);
    }
}
