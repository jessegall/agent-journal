<?php

declare(strict_types=1);

namespace Domain\Integrations\RemoteMcp;

use Laravel\Mcp\Client\OAuth\AuthServerDiscovery;
use Laravel\Mcp\Client\OAuth\DiscoveryResult;
use Override;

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
     * {@inheritDoc}
     */
    #[Override]
    public function discover(string $resourceUrl, string|null $resourceMetadataUrl = null): DiscoveryResult
    {
        $this->serverUrl = $resourceUrl;

        return parent::discover($resourceUrl, $resourceMetadataUrl);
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
