<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether the commands of a background process use the processor.
 */
enum ProcessorUse: string
{
    use ComparesSelf;
    case Working = 'working';
    case Idle = 'idle';
    case Unknown = 'unknown';
}
