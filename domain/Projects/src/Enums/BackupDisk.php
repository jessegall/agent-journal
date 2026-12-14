<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a backup lies compared to the files it holds: on another disk, on the same one, or not known.
 */
enum BackupDisk: string
{
    use ComparesSelf;
    case Other = 'other';
    case Same = 'same';
    case Unknown = 'unknown';

    /**
     * What the page says about where the backup lies, with the warning a backup on the same disk needs.
     */
    public function label(): string
    {
        return match ($this) {
            self::Other => __('projects.backup_disk.label.other'),
            self::Same => __('projects.backup_disk.label.same'),
            self::Unknown => __('projects.backup_disk.label.unknown'),
        };
    }
}
