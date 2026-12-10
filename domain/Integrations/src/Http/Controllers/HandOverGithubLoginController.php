<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Http\Responses\PlainTextResponse;
use Domain\Integrations\Commands\HandOverGithubLogin\HandOverGithubLoginCommand;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Http\Requests\HandOverGithubLoginRequest;
use Domain\Integrations\Http\Resolvers\HandoverCodeDigestResolver;
use Domain\Integrations\Http\Resolvers\WaitingGithubHandoverResolver;
use Domain\Integrations\Http\Support\GithubCredentialService;
use Domain\Integrations\Http\Support\GithubLoginHandover;
use Illuminate\Http\Response;

/**
 * Takes the GitHub CLI's login a handover's script sends with its one-time code: GitHub confirms whose it is and the
 * journal seals it for the handover's owner before the command runs, so the token never travels through the bus.
 *
 * @deprecated
 */
final readonly class HandOverGithubLoginController
{
    public function __construct(private GithubCredentialService $githubCredentials) {}

    #[DispatchesCommand(HandOverGithubLoginCommand::class)]
    public function __invoke(
        HandOverGithubLoginRequest $request,
        HandoverCodeDigestResolver $codeDigest,
        WaitingGithubHandoverResolver $handover,
        JournalCommandDispatcher $dispatchers,
    ): Response {
        $owner = $handover->resolve()->owningActor();
        $handOver = new GithubLoginHandover($dispatchers, $codeDigest->resolve());

        $token = $request->token();
        $credential = $this->githubCredentials->connect($token, $owner, CredentialSource::CliHandover, $handOver);

        return new PlainTextResponse("Connected the journal to GitHub as {$credential->login}. Return to the journal.");
    }
}
