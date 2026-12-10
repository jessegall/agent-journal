<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Dispatches an event, which the rule refuses: a listener would run on what a dependency did.
 */
final readonly class ReminderNotifier
{
    public function notify(Reminder $reminder): void
    {
        event('reminder-fired', [$reminder->getKey()]);
    }
}
