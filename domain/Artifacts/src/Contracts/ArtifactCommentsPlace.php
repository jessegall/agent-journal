<?php

declare(strict_types=1);

namespace Domain\Artifacts\Contracts;

/**
 * Where the comments on an artifact are read; nothing fills it in while nothing takes comments.
 */
interface ArtifactCommentsPlace
{
    /**
     * The address of the comments on the artifact.
     */
    public function addressOf(string $artifactId): string;
}
