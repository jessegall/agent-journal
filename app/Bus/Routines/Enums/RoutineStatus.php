<?php

declare(strict_types=1);

namespace App\Bus\Routines\Enums;

enum RoutineStatus: string
{
    case Ready = 'ready';
    case Running = 'running';
    case Waiting = 'waiting';
    case Undoing = 'undoing';
    case Completed = 'completed';
    case Failed = 'failed';
    case Blocked = 'blocked';

    public function isRunnable(): bool
    {
        return match ($this) {
            self::Ready, self::Running, self::Waiting, self::Undoing => true,
            self::Completed, self::Failed, self::Blocked => false,
        };
    }
}
