<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * The title or the summary of an artifact changed.
 */
final readonly class ArtifactRenamed implements ArtifactHeaderEvent
{
    /**
     * @param  string  $artifactId
     * @param  int  $number
     * @param  string  $actorId  the actor it belongs to
     */
    public function __construct(public string $artifactId, public int $number, public string $actorId) {}
}
