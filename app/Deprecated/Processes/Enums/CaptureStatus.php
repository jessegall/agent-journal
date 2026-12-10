<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Enums;

/**
 * How far a segment's output was kept: still recording, complete, incomplete, found corrupt, or removed by retention.
 *
 * @deprecated
 */
enum CaptureStatus: string
{
    case Recording = 'recording';
    case Complete = 'complete';
    case Incomplete = 'incomplete';
    case Corrupt = 'corrupt';
    case Removed = 'removed';

    public function isComplete(): bool
    {
        return $this === self::Complete;
    }

    /**
     * Whether some of the output is gone for good: never fully stored, changed on disk, or removed.
     */
    public function isLost(): bool
    {
        return match ($this) {
            self::Incomplete, self::Corrupt, self::Removed => true,
            self::Recording, self::Complete => false,
        };
    }
}
