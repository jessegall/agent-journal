<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Models\Project;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A piece of work on storage.
 */
#[Generated('resource-shapes')]
final class StorageOperationResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $storageId
     * @param  Option<string>  $sourceId
     * @param  StorageOperationType  $type
     * @param  string  $generation
     * @param  int  $progress
     * @param  StorageOperationStatus  $status
     * @param  Option<string>  $outcome
     * @param  int  $reservedBytes
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<StorageContentsData>  $agreedFiles
     * @param  int  $failedTries
     * @param  Option<ProjectResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $storageId,
        public readonly Option $sourceId,
        public readonly StorageOperationType $type,
        public readonly string $generation,
        public readonly int $progress,
        public readonly StorageOperationStatus $status,
        public readonly Option $outcome,
        public readonly int $reservedBytes,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $agreedFiles,
        public readonly int $failedTries,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $root,
    ) {}
}
