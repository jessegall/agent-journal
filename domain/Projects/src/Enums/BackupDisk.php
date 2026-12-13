<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

/**
 * Where a backup lies compared to the files it holds: on another disk, on the same one, or not known.
 */
enum BackupDisk: string
{
    case Other = 'other';
    case Same = 'same';
    case Unknown = 'unknown';
}
