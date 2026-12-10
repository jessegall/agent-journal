<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers\CredentialService;

use Domain\Integrations\Http\Resolvers\CredentialService\CredentialServiceResponseResolver;
use Symfony\Component\HttpFoundation\Response;

/**
 * The credential service's one way in, reached only on its Unix socket: answers with the operation the path names.
 *
 * @deprecated
 */
final readonly class CredentialServiceController
{
    public function __invoke(CredentialServiceResponseResolver $response): Response
    {
        return $response->resolve();
    }
}
