<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * Where a restart of a running agent stands: it waits for the running turn to stop, ends its run, and ends restarted
 * on the new settings or failed.
 *
 * @deprecated
 */
enum RestartStage: string
{
    case Waiting = 'waiting';
    case Stopping = 'stopping';
    case Restarted = 'restarted';
    case Failed = 'failed';

    public function isOpen(): bool
    {
        return in_array($this, [self::Waiting, self::Stopping], true);
    }
}
