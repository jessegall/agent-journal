<?php

declare(strict_types=1);

namespace App\Sessions\Enums;

/**
 * Where one turn's physical attempt stands: reserved before its container starts, running, exited, or failed.
 */
enum SessionTurnStatus: string
{
    case Reserved = 'reserved';
    case Running = 'running';
    case Exited = 'exited';
    case Failed = 'failed';

    public function isLive(): bool
    {
        return $this === self::Reserved || $this === self::Running;
    }
}
