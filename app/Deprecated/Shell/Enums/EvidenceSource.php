<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

use App\Deprecated\Processes\Enums\OutputStream;

/**
 * What of a run an actor read: its terminal envelope (every segment's end, status and stream sizes) or a byte range of
 * one stream of one segment.
 * It names what was read, the envelope or one stream, so it is OutputStream's streams plus the envelope by design.
 *
 * @deprecated
 */
enum EvidenceSource: string
{
    case Message = 'envelope';
    case Stdout = 'stdout';
    case Stderr = 'stderr';
    case Merged = 'merged';

    public static function of(OutputStream $stream): self
    {
        return self::from($stream->value);
    }
}
