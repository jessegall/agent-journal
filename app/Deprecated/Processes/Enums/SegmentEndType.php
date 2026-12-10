<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Enums;

/**
 * How a segment's process ended: not yet, exited with a status code, killed by a signal, or with no end known.
 *
 * @deprecated
 */
enum SegmentEndType: string
{
    case NotYet = 'not_yet';
    case Exited = 'exited';
    case Signalled = 'signalled';
    case Unavailable = 'unavailable';

    /**
     * Whether a segment that ended this way left an exit status.
     */
    public function hasStatus(): bool
    {
        return $this === self::Exited;
    }
}
