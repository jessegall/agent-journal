<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\Contracts\ArtifactCommentsPlace;
use Domain\Comments\CommentsDomain;
use Override;

/**
 * The page of the comments on an artifact.
 */
#[RequiresOptionalDomain(CommentsDomain::class)]
final readonly class ArtifactCommentsLink implements ArtifactCommentsPlace
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addressOf(string $artifactId): string
    {
        return route('artifacts.comments', $artifactId);
    }
}
