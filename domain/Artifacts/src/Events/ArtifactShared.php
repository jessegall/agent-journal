<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * A person made a link to an artifact, or replaced it.
 */
final readonly class ArtifactShared implements ArtifactLinkEvent, ArtifactReviewEvent
{
    /**
     * @param  string  $artifactId
     * @param  string  $title
     * @param  string  $actorId  the actor it belongs to
     * @param  string  $userId  the user it belongs to
     * @param  string  $sharerId  who made the link
     */
    public function __construct(
        public string $artifactId,
        public string $title,
        public string $actorId,
        public string $userId,
        public string $sharerId,
    ) {}
}
