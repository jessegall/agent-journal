<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * A person ended the link of an artifact.
 */
final readonly class ArtifactLinkEnded implements ArtifactHeaderEvent, ArtifactLinkEvent
{
    /**
     * @param  string  $artifactId
     * @param  int  $number
     * @param  string  $actorId  the actor it belongs to
     */
    public function __construct(
        public string $artifactId,
        public int $number,
        public string $actorId,
    ) {}
}
