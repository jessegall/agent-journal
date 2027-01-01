<?php

declare(strict_types=1);

namespace App\Engine\Storage\Events;

/**
 * A disk the journal writes on has little room left.
 */
final readonly class DiskRanLow implements StorageEvent
{
    public function __construct(
        public string $name,
        public int $freeBytes,
        public string $occurrence,
    ) {}
}
