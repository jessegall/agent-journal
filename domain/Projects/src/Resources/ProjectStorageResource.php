<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A folder or volume that holds files of a project.
 */
final class ProjectStorageResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly StorageType $type,
        public readonly string $location,
        #[Ulid]
        public readonly string $generation,
        public readonly ProjectStorageStatus $status,
    ) {}
}
