<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Sharing\Enums\LinkDoor;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\ReleaseFault;
use Domain\Artifacts\Enums\ReleaseState;
use Illuminate\Support\Carbon;

#[Generated('resource-shapes')]
final class ArtifactReleaseResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $artifactId
     * @param  string  $reviewerActorId
     * @param  Option<string>  $pendingArtifactId
     * @param  Option<string>  $previewerActorId
     * @param  int  $version
     * @param  string  $origin
     * @param  LinkDoor  $door
     * @param  string  $title
     * @param  ArtifactType  $type
     * @param  string  $writerRules
     * @param  ReleaseState  $state
     * @param  Carbon  $reviewDeadline
     * @param  Option<string>  $manifestHash
     * @param  int  $bytes
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ReleaseFault>  $fault
     * @param  bool  $holdsSystem
     * @param  Option<string>  $privateRules
     * @param  int  $safeCopyNumber
     * @param  Option<int>  $playLength
     * @param  Option<string>  $playDigest
     * @param  int  $safePlayNumber
     * @param  Option<string>  $previewDigest
     * @param  Option<Carbon>  $previewEndsAt
     * @param  Option<Carbon>  $previewedAt
     * @param  Option<string>  $isPending
     */
    public function __construct(
        public readonly string $id,
        public readonly string $artifactId,
        public readonly string $reviewerActorId,
        public readonly Option $pendingArtifactId,
        public readonly Option $previewerActorId,
        public readonly int $version,
        public readonly string $origin,
        public readonly LinkDoor $door,
        public readonly string $title,
        public readonly ArtifactType $type,
        public readonly string $writerRules,
        public readonly ReleaseState $state,
        public readonly Carbon $reviewDeadline,
        public readonly Option $manifestHash,
        public readonly int $bytes,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $fault,
        public readonly bool $holdsSystem,
        public readonly Option $privateRules,
        public readonly int $safeCopyNumber,
        public readonly Option $playLength,
        public readonly Option $playDigest,
        public readonly int $safePlayNumber,
        public readonly Option $previewDigest,
        public readonly Option $previewEndsAt,
        public readonly Option $previewedAt,
        public readonly Option $isPending,
    ) {}
}
