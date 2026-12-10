<?php

declare(strict_types=1);

namespace Domain\Memory\Enums;

use App\Engine\Domains\Concerns\EndsOnce;

/**
 * The status of a memory.
 */
enum MemoryStatus: string
{
    use EndsOnce;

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
