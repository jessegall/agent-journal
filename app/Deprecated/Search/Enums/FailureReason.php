<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Enums;

/**
 * Why a source could not answer, in words that reveal no query, record or private text.
 *
 * @deprecated
 */
enum FailureReason: string
{
    case SourceUnavailable = 'source_unavailable';
    case StorageFailed = 'storage_failed';
    case PositionRefused = 'position_rejected';
    case BatchInvalid = 'batch_invalid';
}
