<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A reminder that answers about its own columns, which a handler may ask, and archives itself, a change only a
 * handler makes.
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

    public function resource(): ReminderResource
    {
        return new ReminderResource((string) $this->getKey(), (string) $this->getAttribute('due_at'), ! $this->isDue());
    }

    public function archive(): void
    {
        $this->setAttribute('archived', true);
        $this->save();
    }

    /**
     * @return HasMany<self, $this>
     */
    public function snoozes(): HasMany
    {
        return $this->hasMany(self::class, 'reminder_id');
    }
}
