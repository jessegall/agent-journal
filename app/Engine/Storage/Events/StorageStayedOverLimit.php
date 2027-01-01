<?php

declare(strict_types=1);

namespace App\Engine\Storage\Events;

/**
 * Clearing all that can be made again was not enough.
 */
final readonly class StorageStayedOverLimit implements StorageEvent
{
    public function __construct(public string $occurrence) {}
}
