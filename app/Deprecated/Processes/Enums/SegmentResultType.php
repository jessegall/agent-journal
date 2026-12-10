<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Enums;

/**
 * How a segment's result stands: the receipt gate answered it, the run only gathered evidence, or no result can be given.
 *
 * @deprecated
 */
enum SegmentResultType: string
{
    case Recorded = 'receipted';
    case EvidenceOnly = 'evidence_only';
    case Unavailable = 'unavailable';
    case NoReader = 'no_reader';
    case Unread = 'unread';
    case Reading = 'reading';
}
