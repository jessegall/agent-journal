<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ArtifactFileType;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A file of an artifact as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ArtifactFileResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Option<string>  $artifactId
     * @param  Option<string>  $versionId
     * @param  string  $actorId
     * @param  Option<string>  $uploadId
     * @param  Option<string>  $name
     * @param  string  $digest
     * @param  int  $size
     * @param  ArtifactFileType  $type
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $artifactId,
        public readonly Option $versionId,
        public readonly string $actorId,
        public readonly Option $uploadId,
        public readonly Option $name,
        public readonly string $digest,
        public readonly int $size,
        public readonly ArtifactFileType $type,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
