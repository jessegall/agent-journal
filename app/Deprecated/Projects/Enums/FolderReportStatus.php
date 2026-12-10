<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Enums;

/**
 * @deprecated
 */
enum FolderReportStatus: string
{
    case Waiting = 'waiting';
    case Confirmed = 'confirmed';
    case Refused = 'refused';
    case Expired = 'expired';
    case Unavailable = 'unavailable';
}
