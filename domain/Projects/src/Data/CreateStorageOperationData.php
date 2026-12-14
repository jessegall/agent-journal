<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\StorageOperationType;

/**
 * The kind of work on a storage, such as filling a new volume with a clone, and the room on its disk it keeps while it
 * runs.
 */
final class CreateStorageOperationData extends JournalData
{
    public function __construct(
        public readonly StorageOperationType $type,
        public readonly int $reservedBytes = 0,
    ) {}

    /**
     * The values of work of the type, keeping the room given.
     */
    public static function of(StorageOperationType $type, int $reservedBytes = 0): self
    {
        return self::from(['type' => $type, 'reservedBytes' => $reservedBytes]);
    }
}
