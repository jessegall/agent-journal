<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far one try of a project's import came.
 */
enum ImportStatus: string
{
    use ComparesSelf;

    case Preparing = 'preparing';
    case Filling = 'filling';
    case Filled = 'filled';
    case Failed = 'failed';

    /**
     * How far the work came: its volume is made first, then waits for the files.
     */
    public static function of(StorageOperationStatus $work, ProjectStorageStatus $storage): self
    {
        return match ($work) {
            StorageOperationStatus::Done => self::Filled,
            StorageOperationStatus::Failed => self::Failed,
            StorageOperationStatus::Running => $storage->is(ProjectStorageStatus::WaitingForFiles)
                ? self::Filling
                : self::Preparing,
        };
    }

    /**
     * Whether its files are still to come.
     */
    public function isUnderWay(): bool
    {
        return $this->isOneOf(self::Preparing, self::Filling);
    }
}
