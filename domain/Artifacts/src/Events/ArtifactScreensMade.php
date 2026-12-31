<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * The screens of a version are all made or given up.
 */
final readonly class ArtifactScreensMade implements ArtifactEvent, ArtifactScreenEvent
{
    /**
     * @param  string  $artifactId
     * @param  int  $number
     * @param  string  $actorId  the actor the artifact belongs to
     * @param  string  $publisherId  the actor who published the version
     * @param  string  $versionId
     * @param  int  $version  the number of the version
     * @param  int  $newest  the number of the artifact's newest version
     */
    public function __construct(
        public string $artifactId,
        public int $number,
        public string $actorId,
        public string $publisherId,
        public string $versionId,
        public int $version,
        public int $newest,
    ) {}
}
