<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A piece of work on storage.
 */
final class StorageOperationResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $storageId
     * @param  StorageOperationType  $type
     * @param  string  $generation
     * @param  int  $progress
     * @param  StorageOperationStatus  $status
     * @param  int  $reservedBytes
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $failedTries
     * @param  Option<string>  $outcome
     * @param  Option<StorageContentsData>  $agreedFiles
     * @param  Option<string>  $sourceId
     * @param  Option<ProjectResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $storageId,
        public readonly StorageOperationType $type,
        public readonly string $generation,
        public readonly int $progress,
        public readonly StorageOperationStatus $status,
        public readonly int $reservedBytes,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $failedTries,
        public readonly Option $outcome = new None(),
        public readonly Option $agreedFiles = new None(),
        public readonly Option $sourceId = new None(),
        public readonly Option $root = new None(),
    ) {}
}
