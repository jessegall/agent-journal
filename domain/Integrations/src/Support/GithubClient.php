<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Integrations\Dtos\GithubIdentity;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use SensitiveParameter;

/**
 * Asks GitHub's API what a token can do: who it belongs to and which repositories it reads. It keeps nothing.
 */
final readonly class GithubClient
{
    private const string API = 'https://api.github.com';

    private const int SECONDS_LIMIT = 20;

    public function __construct(private Factory $http) {}

    /**
     * Who GitHub says the token belongs to; refused when GitHub does not accept the token.
     */
    public function identityOf(#[SensitiveParameter] string $token): GithubIdentity
    {
        $response = $this->request($token)->get('user');

        if (! $response->successful()) {
            throw IntegrationAccountRefused::tokenRefused('GitHub');
        }

        return GithubIdentity::from([
            'remoteId' => (string) $response->json('id'),
            'login' => (string) $response->json('login'),
        ]);
    }

    /**
     * Refuses a repository the token cannot read.
     */
    public function assertReadable(#[SensitiveParameter] string $token, string $repository): void
    {
        $response = $this->request($token)->get("repos/{$repository}");

        if (! $response->successful()) {
            throw RepositoryImportRefused::unreadable($repository);
        }
    }

    // ----------[ Internals ]----------

    /**
     * A request to GitHub's API with the token.
     */
    private function request(#[SensitiveParameter] string $token): PendingRequest
    {
        return $this->http->baseUrl(self::API)
            ->withToken($token)
            ->accept('application/vnd.github+json')
            ->timeout(self::SECONDS_LIMIT);
    }
}
