<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\StorageOperationStatus;

/**
 * How far running storage work came, or how it ended: what the work's own row keeps of an update.
 */
final class StorageOperationStateData extends JournalData
{
    /**
     * @param  StorageOperationStatus  $status
     * @param  int  $progress
     * @param  Option<string>  $outcome  what the work waits for, or why it failed; left out while there is nothing to say
     */
    public function __construct(
        public readonly StorageOperationStatus $status,
        public readonly int $progress,
        public readonly Option $outcome = new None(),
    ) {}
}
