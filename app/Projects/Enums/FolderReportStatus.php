<?php

declare(strict_types=1);

namespace App\Projects\Enums;

enum FolderReportStatus: string
{
    case Waiting = 'waiting';
    case Confirmed = 'confirmed';
    case Refused = 'refused';
    case Expired = 'expired';
    case Unavailable = 'unavailable';
}
