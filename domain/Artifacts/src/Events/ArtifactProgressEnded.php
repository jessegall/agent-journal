<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * Nobody works on the marked screens of an artifact any more.
 */
final readonly class ArtifactProgressEnded implements ArtifactEvent, ArtifactScreenEvent
{
    /**
     * @param  string  $artifactId
     * @param  int  $number
     * @param  string  $actorId  the actor the artifact belongs to
     */
    public function __construct(
        public string $artifactId,
        public int $number,
        public string $actorId,
    ) {}
}
