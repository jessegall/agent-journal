<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use RuntimeException;

/**
 * Thrown when a GraphQL request holds something the journal cannot place.
 */
final class GraphqlUnreadable extends RuntimeException
{
    /**
     * The request is not written as one operation the journal can follow to its end.
     */
    public static function atToken(string $token): self
    {
        return new self("The request cannot be read at “{$token}”.");
    }

    /**
     * The request is larger than the journal reads.
     */
    public static function tooLarge(): self
    {
        return new self('The request is too large to read.');
    }
}
