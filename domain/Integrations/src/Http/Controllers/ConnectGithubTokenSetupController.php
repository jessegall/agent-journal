<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\RenewConnectCode\RenewConnectCodeCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Http\Requests\GithubTokenRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Illuminate\Http\RedirectResponse;

/**
 * Makes the GitHub account the setup or the add project dialog connects: at once with a pasted token, or waiting for the
 * command; then goes on to the address the form names.
 */
final readonly class ConnectGithubTokenSetupController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
    ) {}

    /**
     * Creates the account, or for the command way takes the one that still waits from an earlier try, keeps it for the
     * next steps, or goes back with why GitHub refused the token.
     */
    public function __invoke(GithubTokenRequest $request): RedirectResponse
    {
        $account = $this->waitingAccount($request)->getOrCall(
            fn (): IntegrationAccountResource => $this->newAccount($request),
        );

        SetupGithubData::from(['accountId' => $account->id])->keepIn($request->session());

        return $request->redirectToNext();
    }

    /**
     * The actor's GitHub account that still waits for the command of an earlier try, with a command that works; none with
     * a token, which connects an account of its own.
     *
     * @param  GithubTokenRequest  $request
     * @return Option<IntegrationAccountResource>
     */
    private function waitingAccount(GithubTokenRequest $request): Option
    {
        if ($request->token()->isDefined()) {
            return None::create();
        }

        $actorId = $this->current->actor()->actorId();

        return IntegrationAccount::query()
            ->forActor($actorId)
            ->forProvider(IntegrationManifestData::GITHUB)
            ->withStatus(IntegrationAccountStatus::Waiting)
            ->newestNumberFirst()
            ->option()
            ->map(fn (IntegrationAccount $account): IntegrationAccountResource => $this->commands->dispatch(
                new RenewConnectCodeCommand($account->id),
            ));
    }

    /**
     * Creates one more GitHub account, connected with the token when one is given.
     */
    private function newAccount(GithubTokenRequest $request): IntegrationAccountResource
    {
        $data = CreateIntegrationAccountData::new(
            IntegrationManifestData::GITHUB,
            $request->token(),
            name: $request->name(),
        );

        return $this->commands->dispatch(new CreateIntegrationAccountCommand($data));
    }
}
