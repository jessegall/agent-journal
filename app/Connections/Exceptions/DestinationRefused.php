<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use RuntimeException;

/**
 * An integration request the journal will not send, because of where its recipient's name leads.
 */
final class DestinationRefused extends RuntimeException
{
    public static function unresolved(string $host): self
    {
        return new self("The service host {$host} has no address.");
    }

    public static function alwaysRefused(string $host): self
    {
        return new self("The service host {$host} leads to a loopback, link-local, metadata or reserved address, which integrations never reach.");
    }

    public static function untrustedPrivate(string $host): self
    {
        return new self("The service host {$host} leads to a private network address that no operator approved for integrations.");
    }

    public static function journalItself(string $host): self
    {
        return new self("The service host {$host} is the journal itself, which integrations never reach.");
    }

    public static function connectedElsewhere(string $host): self
    {
        return new self("The request to {$host} connected to another address than the one it was pinned to.");
    }
}
