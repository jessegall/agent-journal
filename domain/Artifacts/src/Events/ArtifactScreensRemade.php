<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * Screens of a version that were made before are made or given up again.
 */
final readonly class ArtifactScreensRemade implements ArtifactEvent, ArtifactScreenEvent
{
    /**
     * @param  string  $artifactId
     * @param  int  $number
     * @param  string  $actorId  the actor the artifact belongs to
     * @param  string  $versionId
     */
    public function __construct(
        public string $artifactId,
        public int $number,
        public string $actorId,
        public string $versionId,
    ) {}
}
