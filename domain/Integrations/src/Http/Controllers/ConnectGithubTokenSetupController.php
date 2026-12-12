<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\GithubTokenRequest;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use PhpOption\Option;

/**
 * Makes the setup's GitHub account: connected at once with a pasted token, then the repositories; or waiting for the
 * command, then the command.
 */
final readonly class ConnectGithubTokenSetupController
{
    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private PageActionResponder $responder,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the account and keeps it for the next steps, or goes back with why GitHub refused the token.
     */
    public function __invoke(GithubTokenRequest $request): RedirectResponse
    {
        try {
            $account = $this->createAccount($request->token());
        } catch (IntegrationAccountRefused $refusal) {
            return $this->responder->backWithError('token', $refusal->getMessage());
        }

        SetupGithubData::from(['accountId' => $account->id])->keepIn($request->session());

        return $this->redirect->to($this->nextHrefOf($request->token()));
    }

    /**
     * Creates the GitHub account, connected with the token when one is given.
     *
     * @param  Option<string>  $token
     * @return IntegrationAccountResource
     */
    private function createAccount(Option $token): IntegrationAccountResource
    {
        $authenticatedActorId = $this->current->actor()->getKey();
        $data = new CreateIntegrationAccountData(IntegrationProvider::Github, $token);

        return $this->commands->dispatch(new CreateIntegrationAccountCommand($authenticatedActorId, $data));
    }

    /**
     * The repositories once a token connected the account, the command while it waits for one.
     *
     * @param  Option<string>  $token
     * @return string
     */
    private function nextHrefOf(Option $token): string
    {
        if ($token->isDefined()) {
            return route('setup.github.repositories');
        }

        return route('setup.github.command');
    }
}
