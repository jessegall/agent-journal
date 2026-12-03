<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Integrations\Commands\ConnectGithubAccount\ConnectGithubAccountCommand;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Http\Requests\GithubTokenRequest;
use Domain\Integrations\Support\GithubApi;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Connects GitHub with a pasted token: GitHub confirms whose it is and the journal seals it before any command runs, so
 * the token never travels through the bus; a token GitHub refuses comes back as the field's error and is kept nowhere.
 */
final readonly class ConnectGithubTokenController
{
    public function __construct(
        private GithubApi $github,
        private IntegrationCredentialStore $credentials,
        private CurrentActor $actors,
    ) {}

    #[Dispatches(ConnectGithubAccountCommand::class)]
    public function __invoke(
        GithubTokenRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $token = $request->token();

        try {
            $identity = $this->github->identityOf($token);
        } catch (GithubTokenRefused $refused) {
            throw ValidationException::withMessages(['token' => $refused->getMessage()]);
        }

        $reference = $this->credentials->seal($this->actors->actor(), IntegrationProvider::Github, $token);
        $source = CredentialSource::PastedToken;
        $credential = new VerifiedCredential($identity->remoteId, $identity->login, $source, $reference);

        try {
            $commands->run(new ConnectGithubAccountCommand($credential));
        } catch (Throwable $unconnected) {
            $this->credentials->erase($reference);

            throw $unconnected;
        }

        return $responses->backWithNotice("Connected to GitHub as {$identity->login}");
    }
}
