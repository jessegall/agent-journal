<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Support\IntegrationSecretReader;
use Illuminate\Http\Response;

/**
 * Gives Git in a container the login of an account, as the lines Git reads.
 */
final readonly class RepositoryLoginResponder
{
    /**
     * The name GitHub takes beside a token.
     */
    private const string USERNAME = 'x-access-token';

    public function __construct(private IntegrationSecretReader $credentials) {}

    /**
     * The username and password lines, never kept on the way.
     */
    public function loginOf(KeyPermit $permit): Response
    {
        $token = $this->credentials->open($permit, IntegrationManifestData::GIT_HOST);
        $body = 'username='.self::USERNAME."\npassword={$token}\n";

        return new Response($body, 200, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }
}
