<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Gateways;

use App\Deprecated\Sharing\Support\ProbeChallengeIssuer;
use App\Deprecated\Sharing\Support\PublicHostValidator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpClient;
use Illuminate\Http\Client\Response;
use App\Deprecated\Sharing\Support\Gateways\GatewayEndpoint;
use App\Deprecated\Sharing\Support\Gateways\GatewayHealth;

/**
 * A gateway's health probe: a single-use challenge fetched through the public origin over HTTPS, from a host that
 * resolves only to public addresses, in five seconds, without following a redirect, and answered with the challenge.
 *
 * @deprecated
 */
final readonly class ChallengeProbe
{
    private const int SECONDS = 5;

    public const string REDIRECTED = 'The public origin redirected the probe.';

    public function __construct(
        private HttpClient $http,
        private ProbeChallengeIssuer $challenges,
        private PublicHostValidator $addresses,
    ) {}

    public function health(GatewayEndpoint $endpoint): GatewayHealth
    {
        $host = (string) parse_url($endpoint->publicOrigin, PHP_URL_HOST);

        if ($this->hasInsecureEndpoint($endpoint, $host)) {
            return new GatewayHealth(['The public origin is not a public HTTPS address.']);
        }

        $challenge = $this->challenges->issue();

        try {
            $response = $this->fetchChallenge($endpoint, $challenge);
        } catch (ConnectionException) {
            return new GatewayHealth(['The public origin did not answer the probe in time.']);
        }

        return $this->healthOfResponse($response, $challenge);
    }

    /**
     * The challenge fetched through the public origin, without following a redirect.
     *
     * @throws ConnectionException
     */
    private function fetchChallenge(GatewayEndpoint $endpoint, string $challenge): Response
    {
        $url = rtrim($endpoint->publicOrigin, '/')."/_probe/{$challenge}";

        return $this->http->timeout(self::SECONDS)->withoutRedirecting()->get($url);
    }

    private function healthOfResponse(Response $response, string $challenge): GatewayHealth
    {
        if ($response->redirect()) {
            return new GatewayHealth([self::REDIRECTED]);
        }

        if ($this->matchesChallenge($response, $challenge)) {
            return GatewayHealth::healthy();
        }

        return new GatewayHealth(
            ['The public origin did not answer the probe with its challenge.'],
        );
    }

    private function hasInsecureEndpoint(GatewayEndpoint $endpoint, string $host): bool
    {
        return ! str_starts_with($endpoint->publicOrigin, 'https://') || ! $this->addresses->isPublic($host);
    }

    private function matchesChallenge(Response $response, string $challenge): bool
    {
        return $response->ok() && substr(
            $response->body(),
            0,
            64,
        ) === $challenge;
    }
}
