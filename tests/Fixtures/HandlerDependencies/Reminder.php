<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

use Illuminate\Database\Eloquent\Model;

/**
 * A reminder that answers about its own columns, which a handler may ask.
 */
final class Reminder extends Model
{
    public function isDue(): bool
    {
        return ! (bool) $this->getAttribute('fired');
    }

    public function snoozeUntil(string $dueAt): void
    {
        $this->setAttribute('due_at', $dueAt);
    }
}
