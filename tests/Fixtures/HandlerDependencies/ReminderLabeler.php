<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Only works out a label, but is handed the model itself, which the rule refuses: a class a handler uses takes the
 * model's resource.
 */
final readonly class ReminderLabeler
{
    public function labelOf(Reminder $reminder): string
    {
        return "Reminder {$reminder->getKey()}";
    }
}
