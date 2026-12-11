<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

use Spatie\LaravelData\Resource;

/**
 * The reminder as a value, which the reminder makes and a handler hands to the classes it uses.
 */
final class ReminderResource extends Resource
{
    public function __construct(
        public string $id,
        public string $dueAt,
        public bool $isFired,
    ) {}
}
