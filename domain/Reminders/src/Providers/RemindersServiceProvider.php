<?php

declare(strict_types=1);

namespace Domain\Reminders\Providers;

use Domain\Reminders\Models\Reminder;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the reader of the caller's own reminders and registers the stable link name of a reminder.
 *
 * @deprecated
 */
final class RemindersServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/reminders.php');
    }
}
