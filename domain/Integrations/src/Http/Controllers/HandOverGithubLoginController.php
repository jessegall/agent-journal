<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use Domain\Integrations\Commands\HandOverGithubLogin\HandOverGithubLoginCommand;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Http\Requests\HandOverGithubLoginRequest;
use Domain\Integrations\Http\Resolvers\HandoverCodeDigestResolver;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Support\GithubApi;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Illuminate\Http\Response;
use Throwable;

/**
 * Takes the GitHub CLI's login a handover's script sends with its one-time code: GitHub confirms whose it is and the
 * journal seals it for the handover's owner before the command runs, so the token never travels through the bus.
 */
final readonly class HandOverGithubLoginController
{
    public function __construct(private GithubApi $github, private IntegrationCredentialStore $credentials) {}

    #[Dispatches(HandOverGithubLoginCommand::class)]
    public function __invoke(
        HandOverGithubLoginRequest $request,
        HandoverCodeDigestResolver $codeDigest,
        JournalCommands $dispatchers,
    ): Response {
        $digest = $codeDigest->resolve();
        $handover = GithubHandover::findWaitingByDigest($digest);

        if ($handover === null) {
            return $this->plainResponse(GithubHandoverRefused::codeUnknown()->getMessage(), 401);
        }

        $token = $request->token();

        try {
            $identity = $this->github->identityOf($token);
        } catch (GithubTokenRefused $refused) {
            return $this->plainResponse($refused->getMessage(), 422);
        }

        $reference = $this->credentials->seal($handover->owningActor(), IntegrationProvider::Github, $token);
        $source = CredentialSource::CliHandover;
        $credential = new VerifiedCredential($identity->remoteId, $identity->login, $source, $reference);
        $handOver = new HandOverGithubLoginCommand($digest, $credential);

        try {
            $dispatchers->runAsJournal(CommandEntry::GithubHandover, 'github handover', $handOver);
        } catch (GithubHandoverRefused $refused) {
            $this->credentials->erase($reference);

            return $this->plainResponse($refused->getMessage(), 401);
        } catch (Throwable $unconnected) {
            $this->credentials->erase($reference);

            throw $unconnected;
        }

        return $this->plainResponse("Connected the journal to GitHub as {$identity->login}. Return to the journal.", 200);
    }

    private function plainResponse(string $text, int $status): Response
    {
        return new Response($text, $status, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}
