<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

use App\Deprecated\Support\Resolver\ModelResolver;

/**
 * The resolver of the reminders, which only a handler may name.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Reminder>
 */
abstract class ReminderResolver extends ModelResolver
{
    public static function modelClass(): string
    {
        return Reminder::class;
    }
}
