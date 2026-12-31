<?php

declare(strict_types=1);

namespace App\Engine\Dispatching\Enums;

/**
 * Whether the engine that owns an installation runs.
 */
enum EngineMode: string
{
    case Running = 'running';
    case Stopped = 'stopped';
}
