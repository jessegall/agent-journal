<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use Laravel\Mcp\Exceptions\ClientException;

/**
 * Thrown when a remote server did not answer within the time one task may take.
 */
final class RemoteServerTimedOut extends ClientException
{
    /**
     * No time is left for another request.
     */
    public static function beforeRequest(): self
    {
        return new self('The server did not answer in time.');
    }
}
