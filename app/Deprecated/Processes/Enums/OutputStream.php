<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Enums;

/**
 * The stream an output chunk was read from; Merged when a segment's standard output and error share one pipe.
 *
 * @deprecated
 */
enum OutputStream: string
{
    case Stdout = 'stdout';
    case Stderr = 'stderr';
    case Merged = 'merged';
}
