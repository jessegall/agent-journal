<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * What a handler asks for a reminder's newest due time, bound to DatabaseReminderStore.
 */
interface ReminderStore
{
    public function newestDueAt(): string;
}
