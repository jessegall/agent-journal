<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Enums;

/**
 * Where a request to add a folder by its one-line script stands: waiting for the script, the folder it reported
 * awaiting the owner's yes, confirmed and listed for the updater, or cancelled.
 *
 * @deprecated
 */
enum ProjectExportAttemptStatus: string
{
    case Waiting = 'waiting';
    case Reported = 'reported';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    /**
     * Whether a request in this status still waits for its script or for the owner.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::Waiting, self::Reported], true);
    }
}
