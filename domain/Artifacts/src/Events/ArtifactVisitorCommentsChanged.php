<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * The comments of visitors on an artifact, or whether its link takes them, changed.
 */
final readonly class ArtifactVisitorCommentsChanged implements ArtifactLinkEvent
{
    /**
     * @param  string  $artifactId
     * @param  string  $actorId  the actor it belongs to
     */
    public function __construct(
        public string $artifactId,
        public string $actorId,
    ) {}
}
