<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\StorageOperationType;

/**
 * The kind of work another domain does on the project's newest volume, such as filling it with a clone.
 */
final class CreateStorageOperationData extends JournalData
{
    public function __construct(
        public readonly StorageOperationType $type,
    ) {}
}
