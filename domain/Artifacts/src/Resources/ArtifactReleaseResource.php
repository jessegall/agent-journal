<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ArtifactType;
use App\Engine\Sharing\Enums\LinkDoor;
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
     * @param  Option<string>  $isPending
     */
    public function __construct(
        public readonly string $id,
        public readonly string $artifactId,
        public readonly string $reviewerActorId,
        public readonly Option $pendingArtifactId,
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
        public readonly Option $isPending,
    ) {}
}
