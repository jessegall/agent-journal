<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;

#[Generated('resource-shapes')]
final class ArtifactReleaseScreenResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $releaseId,
        public readonly int $position,
        public readonly string $caption,
        public readonly int $width,
        public readonly int $height,
        public readonly int $length,
        public readonly string $digest,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
