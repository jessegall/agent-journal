<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\IntegrationTokenRequest;
use Domain\Integrations\Http\Requests\StoreIntegrationTokenRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class StoreIntegrationTokenController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
        private CurrentActor $current,
    ) {}

    /**
     * Connects the waiting account the address names, or a new account of the service, with the token and the reads
     * the page showed, and opens the account.
     */
    public function __invoke(StoreIntegrationTokenRequest $request, IntegrationTokenRequest $target): RedirectResponse
    {
        $accountId = $target->target()
            ->map($this->connect(?, $request))
            ->getOrCall(fn (): string => $this->create($target, $request));

        return $this->redirect->route('integrations.show', $accountId);
    }

    /**
     * Connects the waiting account with the token, managed by the viewer who gave it, and gives its id.
     */
    private function connect(IntegrationAccount $account, StoreIntegrationTokenRequest $request): string
    {
        $code = $account->oneTimeCode()->getOrThrow(IntegrationAccountRefused::codeRefused());
        $data = UpdateIntegrationAccountData::connecting($code, $request->token(), $request->approval());

        $ownerId = new Some($this->current->actor()->actorId());

        $this->commands->dispatch(new UpdateIntegrationAccountCommand($account->id, $data, $ownerId));

        return $account->id;
    }

    /**
     * Creates an account of the service connected with the token, and gives its id.
     */
    private function create(IntegrationTokenRequest $target, StoreIntegrationTokenRequest $request): string
    {
        $data = CreateIntegrationAccountData::new($target->service()->key, $request->token(), $request->approval());

        return $this->commands->dispatch(new CreateIntegrationAccountCommand($data))->id;
    }
}
