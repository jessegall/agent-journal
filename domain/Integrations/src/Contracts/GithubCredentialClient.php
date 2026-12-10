<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use App\Deprecated\Actors\ActorReference;
use Domain\Integrations\Data\GithubRepository;
use Domain\Integrations\Data\GithubRepositoryPage;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Data\SealedGithubLoginData;
use Domain\Integrations\Enums\GitBodyEncoding;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * The GitHub operations the credential service runs with a sealed credential the app holds only by reference: none of
 * them gives a credential back.
 *
 * @deprecated
 */
interface GithubCredentialClient
{
    /**
     * Checks the token with GitHub and seals it for the owner, giving the account it belongs to and the reference.
     *
     * @throws GithubTokenRefused
     */
    public function seal(#[SensitiveParameter] string $token, ActorReference $owner): SealedGithubLoginData;

    /**
     * Erases the sealed credential; one already gone is fine.
     */
    public function erase(HeldCredentialData $credential): void;

    /**
     * @throws CredentialUnreadable
     * @throws GithubTokenRefused
     */
    public function repositories(HeldCredentialData $credential, int $page, int $perPage): GithubRepositoryPage;

    /**
     * @throws CredentialUnreadable
     * @throws GithubTokenRefused
     */
    public function verifyRepository(HeldCredentialData $credential, string $fullName): GithubRepository;

    /**
     * @throws CredentialUnreadable
     */
    public function advertisement(HeldCredentialData $credential, string $fullName): Response;

    /**
     * @throws CredentialUnreadable
     */
    public function uploadPack(
        HeldCredentialData $credential,
        string $fullName,
        string $body,
        GitBodyEncoding $encoding,
    ): Response;
}
