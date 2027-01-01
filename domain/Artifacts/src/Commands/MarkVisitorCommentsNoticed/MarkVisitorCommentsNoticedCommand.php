<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\MarkVisitorCommentsNoticed;

use App\Engine\Bus\Attributes\Target;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Models\Artifact;

/**
 * Keeps that the person who shares was told of the new comments of visitors on an artifact.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class MarkVisitorCommentsNoticedCommand extends ArtifactCommand
{
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
    ) {}
}
