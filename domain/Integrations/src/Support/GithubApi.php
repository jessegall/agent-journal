<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Integrations\Dtos\GithubIdentity;
use Domain\Integrations\Exceptions\GithubTokenRefused;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use SensitiveParameter;

/**
 * Asks GitHub's API on behalf of a token: who it belongs to, so a token is only kept once GitHub confirmed it.
 */
final readonly class GithubApi
{
    private const string USER_ADDRESS = 'https://api.github.com/user';

    private const string API_VERSION = '2022-11-28';

    private const int TIMEOUT_SECONDS = 10;

    public function __construct(private Factory $http) {}

    /**
     * @throws GithubTokenRefused
     */
    public function identityOf(#[SensitiveParameter] string $token): GithubIdentity
    {
        try {
            $response = $this->http->withToken($token)
                ->accept('application/vnd.github+json')
                ->withHeaders(['X-GitHub-Api-Version' => self::API_VERSION])
                ->timeout(self::TIMEOUT_SECONDS)
                ->get(self::USER_ADDRESS);
        } catch (ConnectionException $unreached) {
            throw GithubTokenRefused::unanswered($unreached);
        }

        if ($response->status() === 401) {
            throw GithubTokenRefused::badCredentials();
        }

        if (! $response->successful()) {
            throw GithubTokenRefused::unanswered();
        }

        return new GithubIdentity((string) $response->json('id'), (string) $response->json('login'));
    }
}
