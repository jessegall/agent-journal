<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use LogicException;

/**
 * A chat mark registration names an event class or interface that already has a factory.
 *
 * @deprecated
 */
final class RepeatedChatMark extends LogicException
{
    public static function forKey(string $key): self
    {
        return new self("The event {$key} already has a chat mark factory.");
    }
}
