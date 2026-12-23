<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

/**
 * Whether the programs of a background process use the processor.
 */
enum ProcessorUse: string
{
    case Working = 'working';
    case Idle = 'idle';
    case Unknown = 'unknown';
}
