<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\LinkEndReason;
use Illuminate\Support\Carbon;

#[Generated('resource-shapes')]
final class ArtifactLinkResource extends JournalResource
{
    /**
     * @param  string  $artifactId
     * @param  Option<string>  $releaseId
     * @param  string  $issuerActorId
     * @param  string  $operationId
     * @param  Option<string>  $secretDigest
     * @param  int  $generation
     * @param  Carbon  $issuedAt
     * @param  Carbon  $expiresAt
     * @param  Option<Carbon>  $endedAt
     * @param  Option<LinkEndReason>  $endReason
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $artifactId,
        public readonly Option $releaseId,
        public readonly string $issuerActorId,
        public readonly string $operationId,
        public readonly Option $secretDigest,
        public readonly int $generation,
        public readonly Carbon $issuedAt,
        public readonly Carbon $expiresAt,
        public readonly Option $endedAt,
        public readonly Option $endReason,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
