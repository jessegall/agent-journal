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
use Domain\Integrations\Http\Requests\GithubTokenRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Makes the GitHub account the setup or the add project dialog connects: at once with a pasted token, or waiting for the
 * command; then goes on to the address the form names.
 */
final readonly class ConnectGithubTokenSetupController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
        private CurrentActor $current,
    ) {}

    /**
     * Creates the account, or for the command way takes the one made on an earlier try, keeps it for the next steps, or
     * goes back with why GitHub refused the token.
     */
    public function __invoke(GithubTokenRequest $request): RedirectResponse
    {
        $account = $this->accountFor($request->token());

        SetupGithubData::from(['accountId' => $account->id])->keepIn($request->session());

        return $this->redirect->to($request->nextAddress());
    }

    /**
     * The account the step goes on with: the earlier one for the command way, or a new one.
     *
     * @param  Option<string>  $token
     * @return IntegrationAccountResource
     */
    private function accountFor(Option $token = new None()): IntegrationAccountResource
    {
        return $this->previousAccount($token)->getOrCall(
            fn (): IntegrationAccountResource => $this->newAccount($token),
        );
    }

    /**
     * The actor's GitHub account from an earlier try with a command that works, for the command way; none with a token,
     * which makes its own.
     *
     * @param  Option<string>  $token
     * @return Option<IntegrationAccountResource>
     */
    private function previousAccount(Option $token = new None()): Option
    {
        if ($token->isDefined()) {
            return None::create();
        }

        $actorId = $this->current->actor()->actorId();

        return IntegrationAccount::query()->forActor($actorId)->forProvider(IntegrationManifestData::GITHUB)->option()
            ->map(fn (IntegrationAccount $account): IntegrationAccountResource => $this->commands->dispatch(
                new RenewConnectCodeCommand($account->id),
            ));
    }

    /**
     * Creates the GitHub account, connected with the token when one is given.
     *
     * @param  Option<string>  $token
     * @return IntegrationAccountResource
     */
    private function newAccount(Option $token = new None()): IntegrationAccountResource
    {
        $data = CreateIntegrationAccountData::new(IntegrationManifestData::GITHUB, $token);

        return $this->commands->dispatch(new CreateIntegrationAccountCommand($data));
    }
}
