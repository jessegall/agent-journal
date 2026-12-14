<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\StorageOperationStatus;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * How far a piece of work on storage came, and how it ended: in plain words, with the volume it made when it made one.
 */
final class UpdateStorageOperationData extends JournalData
{
    /**
     * @param  StorageOperationStatus  $status
     * @param  int  $progress
     * @param  string  $outcome
     * @param  StorageStepResultData  $result
     */
    public function __construct(
        public readonly StorageOperationStatus $status,
        public readonly int $progress,
        #[Present]
        public readonly string $outcome,
        #[Present]
        public readonly StorageStepResultData $result,
    ) {}
}
