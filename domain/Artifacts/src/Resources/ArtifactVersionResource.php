<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A version of an artifact as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ArtifactVersionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $artifactId
     * @param  string  $actorId
     * @param  Option<string>  $systemArtifactId
     * @param  int  $number
     * @param  string  $change
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<int>  $systemVersion
     * @param  Option<bool>  $isInteractive
     * @param  bool  $isInProgress
     * @param  Option<ArtifactResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $artifactId,
        public readonly string $actorId,
        public readonly Option $systemArtifactId,
        public readonly int $number,
        public readonly string $change,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $systemVersion,
        public readonly Option $isInteractive,
        public readonly bool $isInProgress,
        #[RelatedResourceOf(Artifact::class)]
        public readonly Option $root,
    ) {}
}
