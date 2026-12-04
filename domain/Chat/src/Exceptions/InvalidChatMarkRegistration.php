<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use LogicException;

/**
 * A chat mark registration Chat may not make: a key that is no event, one another domain keeps to itself, or a key
 * looked up that was never registered.
 */
final class InvalidChatMarkRegistration extends LogicException
{
    public static function notEvent(string $key): self
    {
        return new self("A chat mark is registered for {$key}, which is no event class or event interface.");
    }

    public static function unexported(string $key, string $domain): self
    {
        return new self("A chat mark is registered for {$key}, which the {$domain} domain does not export.");
    }

    public static function missing(string $key): self
    {
        return new self("The event {$key} has no chat mark factory.");
    }
}
