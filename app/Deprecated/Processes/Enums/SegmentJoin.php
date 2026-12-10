<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Enums;

/**
 * How a command segment joins the segment after it.
 *
 * @deprecated
 */
enum SegmentJoin: string
{
    case Pipe = 'pipe';
    case And = 'and';
    case Or = 'or';
    case Sequence = 'sequence';
    case End = 'end';
}
