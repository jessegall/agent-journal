<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support\CredentialService;

use App\Actors\ActorReference;
use Domain\Integrations\Data\GithubRepository;
use Domain\Integrations\Data\GithubRepositoryPage;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Data\SealedGithubLoginData;
use Domain\Integrations\Enums\GitBodyEncoding;
use Domain\Integrations\Enums\GithubTokenUse;
use Domain\Integrations\Enums\GitRead;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Domain\Integrations\Http\Support\GitResponseStream;
use Domain\Integrations\Support\GithubApi;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Illuminate\Http\Client\Response;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The credential service's own work: the only code that seals and opens a GitHub token, and opens one only to run a
 * fixed GitHub read with it.
 */
final readonly class GithubCredentialOperator
{
    public function __construct(private IntegrationCredentialStore $store, private GithubApi $github) {}

    /**
     * @throws GithubTokenRefused
     */
    public function seal(#[SensitiveParameter] string $token, ActorReference $owner): SealedGithubLoginData
    {
        $identity = $this->github->identityOf($token);
        $reference = $this->store->seal($owner, IntegrationProvider::Github, $token);

        return new SealedGithubLoginData($identity->remoteId, $identity->login, $reference);
    }

    public function erase(HeldCredentialData $credential): void
    {
        $this->store->erase($credential->reference);
    }

    /**
     * @throws CredentialUnreadable
     * @throws GithubTokenRefused
     */
    public function repositories(HeldCredentialData $credential, int $page, int $perPage): GithubRepositoryPage
    {
        return $this->github->repositoriesPage($this->tokenOf($credential), $page, $perPage);
    }

    /**
     * @throws CredentialUnreadable
     * @throws GithubTokenRefused
     */
    public function verifyRepository(HeldCredentialData $credential, string $fullName): GithubRepository
    {
        return $this->github->repository($this->tokenOf($credential), $fullName);
    }

    /**
     * @throws CredentialUnreadable
     * @throws GithubTokenRefused when GitHub does not answer the read
     */
    public function advertisement(HeldCredentialData $credential, string $fullName): StreamedResponse
    {
        $upstream = $this->github->gitAdvertisement($this->tokenOf($credential), $fullName);

        return $this->checkedResponse($upstream, GitRead::Advertisement);
    }

    /**
     * @throws CredentialUnreadable
     * @throws GithubTokenRefused when GitHub does not answer the read
     */
    public function uploadPack(
        HeldCredentialData $credential,
        string $fullName,
        string $body,
        GitBodyEncoding $encoding,
    ): StreamedResponse {
        $upstream = $this->github->gitPack($this->tokenOf($credential), $fullName, $body, $encoding);

        return $this->checkedResponse($upstream, GitRead::Pack);
    }

    /**
     * @throws GithubTokenRefused
     */
    private function checkedResponse(Response $upstream, GitRead $read): StreamedResponse
    {
        if (! $upstream->successful()) {
            throw GithubTokenUse::Kept->unchecked();
        }

        return GitResponseStream::of($upstream, $read);
    }

    /**
     * @throws CredentialUnreadable
     */
    private function tokenOf(HeldCredentialData $credential): string
    {
        $owner = $credential->ownerReference();

        return $this->store->open($credential->reference, $owner, IntegrationProvider::Github);
    }
}
