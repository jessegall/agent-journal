<?php

declare(strict_types=1);

namespace Domain\Memory\Enums;

/**
 * Where a memory stands.
 */
enum MemoryStatus: string
{
    case Active = 'active';
    case Faded = 'faded';

    /**
     * Whether the memory has ended.
     */
    public function isEnded(): bool
    {
        return false;
    }
}
