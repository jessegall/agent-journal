<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Integrations\Commands\ConnectGithubAccount\ConnectGithubAccountCommand;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Http\Requests\GithubTokenRequest;
use Domain\Integrations\Http\Support\GithubCredentialService;
use Illuminate\Http\RedirectResponse;

/**
 * Connects GitHub with a pasted token: GitHub confirms whose it is and the journal seals it before any command runs, so
 * the token never travels through the bus; a token GitHub refuses comes back as the field's error and is kept nowhere.
 *
 * @deprecated
 */
final readonly class ConnectGithubTokenController
{
    public function __construct(
        private GithubCredentialService $githubCredentials,
        private CommandBus $commands,
        private CurrentActor $actors,
    ) {}

    #[DispatchesCommand(ConnectGithubAccountCommand::class)]
    public function __invoke(GithubTokenRequest $request, PageActionResponder $responses): RedirectResponse
    {
        $credential = $this->githubCredentials->connect(
            $request->token(),
            $this->actors->actor(),
            CredentialSource::PastedToken,
            $this->connectAccount(...),
        );

        return $responses->backWithNotice("Connected to GitHub as {$credential->login}");
    }

    private function connectAccount(VerifiedCredential $credential): void
    {
        $this->commands->run(new ConnectGithubAccountCommand($credential));
    }
}
