<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use Domain\Artifacts\Dto\LinkAddress;
use Domain\Artifacts\Http\Data\ArtifactReviewData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactLinkLease;

/**
 * Reads where sharing of an artifact stands.
 */
final readonly class ReviewReader
{
    /**
     * The address links open at, and the link the artifact has.
     */
    public function reviewOf(Artifact $artifact): ArtifactReviewData
    {
        $link = ArtifactLink::findById($artifact->id);
        $open = $link->filter(static fn (ArtifactLink $link): bool => $link->secret_digest->isDefined());

        return ArtifactReviewData::from([
            'address' => ArtifactLinkLease::runningAddress()->map(static fn (LinkAddress $address): string => $address->origin),
            'linkEndsAt' => $open->map(static fn (ArtifactLink $link): string => $link->expires_at->utc()->toIso8601String()),
            'generation' => $link->map(static fn (ArtifactLink $link): int => $link->generation)->getOrElse(0),
        ]);
    }
}
