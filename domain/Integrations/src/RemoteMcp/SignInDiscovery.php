<?php

declare(strict_types=1);

namespace Domain\Integrations\RemoteMcp;

use Illuminate\Http\Client\PendingRequest;
use Laravel\Mcp\Client\OAuth\AuthServerDiscovery;
use Laravel\Mcp\Client\OAuth\DiscoveryResult;
use Override;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Finds where a remote server signs in, also when the server names that place with a closing slash the place itself
 * leaves out, as Google does.
 */
final class SignInDiscovery extends AuthServerDiscovery
{
    /**
     * The address of the server whose sign-in is looked for.
     */
    private string $serverUrl = '';

    /**
     * The status of the last answer to a request for a token; zero while there was none.
     */
    private int $tokenStatus = 0;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function discover(string $resourceUrl, string|null $resourceMetadataUrl = null): DiscoveryResult
    {
        $this->serverUrl = $resourceUrl;

        try {
            return parent::discover($resourceUrl, $resourceMetadataUrl);
        } finally {
            // Only what is asked after the place of the sign-in was found is about a token.
            $this->tokenStatus = 0;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pin(PendingRequest $request): PendingRequest
    {
        return parent::pin($request)->withResponseMiddleware(function (ResponseInterface $response): ResponseInterface {
            $this->tokenStatus = $response->getStatusCode();

            return $response;
        });
    }

    /**
     * Whether the server answered that the token it was given is no good, and did not just fail to answer.
     */
    public function isTokenRefused(): bool
    {
        return in_array($this->tokenStatus, [Response::HTTP_BAD_REQUEST, Response::HTTP_UNAUTHORIZED], true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function issuerFrom(array $resourceMetadata): string|null
    {
        $named = parent::issuerFrom($resourceMetadata);

        if ($named === null || ! str_ends_with($named, '/')) {
            return $named;
        }

        $this->requireFetchable($named, $this->serverUrl);

        $bare = rtrim($named, '/');

        if ($this->fetchMetadata($named)->issuer === $bare) {
            return $bare;
        }

        return $named;
    }
}
