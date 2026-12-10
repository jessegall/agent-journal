<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Enums;

/**
 * Why a reader keeps a position in a segment: reading it live as output arrives, or replaying its retained bytes.
 *
 * @deprecated
 */
enum PositionPurpose: string
{
    case Live = 'live';
    case Replay = 'replay';
}
