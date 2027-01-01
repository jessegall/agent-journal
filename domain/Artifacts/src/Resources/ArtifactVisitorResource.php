<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;

/**
 * A visitor of a public link whose words were sent to an agent.
 */
#[Generated('resource-shapes')]
final class ArtifactVisitorResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $artifactId,
        public readonly string $inboxId,
        public readonly string $actorId,
        public readonly string $name,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
