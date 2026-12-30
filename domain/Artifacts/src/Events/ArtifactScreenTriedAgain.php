<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * A screen that was given up waits to be made again.
 */
final readonly class ArtifactScreenTriedAgain implements ArtifactEvent, ArtifactScreenEvent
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
