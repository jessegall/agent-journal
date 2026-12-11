<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Reads a reminder through its resolver for a handler, which the rule refuses: its answer rests on records the
 * handler did not hand it.
 */
final readonly class ReminderFinder
{
    public function dueAtOf(string $reminderId): string
    {
        return (string) ReminderResolver::one($reminderId)->resolve()->getAttribute('due_at');
    }
}
