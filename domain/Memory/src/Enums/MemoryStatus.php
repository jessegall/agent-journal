<?php

declare(strict_types=1);

namespace Domain\Memory\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;

/**
 * The status of a memory.
 */
enum MemoryStatus: string
{
    use ComparesSelf;
    use StaysEnded;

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
