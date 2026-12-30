<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * An artifact got a new version.
 */
final readonly class ArtifactPublished implements ArtifactHeaderEvent, ArtifactVersionEvent
{
    /**
     * @param  string  $artifactId
     * @param  int  $number
     * @param  string  $actorId  the actor it belongs to
     * @param  int  $version
     */
    public function __construct(
        public string $artifactId,
        public int $number,
        public string $actorId,
        public int $version,
    ) {}
}
