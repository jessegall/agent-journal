<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A piece of work on storage.
 */
final class StorageOperationResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly StorageOperationType $type,
        public readonly StorageOperationStatus $status,
        public readonly int $progress,
        public readonly string $outcome,
    ) {}
}
