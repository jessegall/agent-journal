<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Acts on the outside with what a handler gives it, which the rule allows.
 */
final readonly class CalendarService
{
    public function moveEvent(string $reminderId, string $startsAt): void
    {
        file_put_contents('php://memory', "{$reminderId} {$startsAt}");
    }
}
