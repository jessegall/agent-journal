<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use Domain\Projects\Enums\ProjectDockerStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A project folder's own Docker: which folder it belongs to, and how far its lifecycle is.
 */
final class ProjectDockerStoreResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly ProjectDockerStatus $state,
    ) {}
}
