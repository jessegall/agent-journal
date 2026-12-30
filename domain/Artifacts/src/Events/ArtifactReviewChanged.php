<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * The review of a frozen copy of an artifact changed.
 */
final readonly class ArtifactReviewChanged implements ArtifactHeaderEvent, ArtifactReviewEvent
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
