<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * Whether the link of an artifact lets visitors play it changed.
 */
final readonly class ArtifactVisitorPlayChanged implements ArtifactLinkEvent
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
