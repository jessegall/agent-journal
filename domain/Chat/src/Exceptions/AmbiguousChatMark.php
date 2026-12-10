<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use LogicException;

/**
 * Two chat mark registrations match one event equally closely, so neither may make its mark.
 *
 * @deprecated
 */
final class AmbiguousChatMark extends LogicException
{
    /**
     * @param  list<string>  $keys
     */
    public static function forEvent(string $event, array $keys): self
    {
        $named = implode(' and ', $keys);

        return new self("The event {$event} matches the chat mark registrations {$named} equally closely.");
    }
}
