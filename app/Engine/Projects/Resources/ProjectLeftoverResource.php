<?php

declare(strict_types=1);

namespace App\Engine\Projects\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What is left of a deleted project, and whether it is cleaned up.
 */
final class ProjectLeftoverResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $projectName,
        public readonly int $projectNumber,
        public readonly bool $isCleaned,
    ) {}
}
