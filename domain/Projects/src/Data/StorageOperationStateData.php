<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\StorageOperationStatus;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * How far running storage work came, or how it ended: what the work's own row keeps of an update.
 */
final class StorageOperationStateData extends JournalData
{
    public function __construct(
        public readonly StorageOperationStatus $status,
        public readonly int $progress,
        #[Present]
        public readonly string $outcome,
    ) {}
}
