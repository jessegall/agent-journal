<?php

declare(strict_types=1);

namespace App\Sessions\Enums;

/**
 * How a kept driver's turn ended: completed by its provider, failed after the provider took its prompt, or with no
 * way to know whether the provider took its prompt at all.
 */
enum TurnEnd: string
{
    case Completed = 'completed';
    case Failed = 'failed';
    case Unknown = 'unknown';
}
