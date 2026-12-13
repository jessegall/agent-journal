<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What one actor works in for a project.
 */
final class ProjectCheckoutResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $storageId,
        public readonly FolderMode $mode,
        public readonly ProjectCheckoutStatus $status,
        public readonly string $startCommit,
        public readonly string $branch,
    ) {}
}
