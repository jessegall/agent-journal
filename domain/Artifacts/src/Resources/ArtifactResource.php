<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Artifacts\Contracts\ArtifactContract;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Models\ArtifactVersion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An artifact as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ArtifactResource extends JournalResource implements ArtifactContract
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $userId
     * @param  Option<string>  $systemArtifactId
     * @param  Option<string>  $inProgressActorId
     * @param  int  $number
     * @param  ArtifactType  $type
     * @param  string  $title
     * @param  Option<string>  $summary
     * @param  Option<string>  $projectKey
     * @param  int  $version
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $holdsChatFile
     * @param  Option<int>  $systemVersion
     * @param  list<string>  $inProgressScreens
     * @param  Option<Carbon>  $inProgressUntil
     * @param  Option<Collection<int, ArtifactVersionResource>>  $versions
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $userId,
        public readonly Option $systemArtifactId,
        public readonly Option $inProgressActorId,
        public readonly int $number,
        public readonly ArtifactType $type,
        public readonly string $title,
        public readonly Option $summary,
        public readonly Option $projectKey,
        public readonly int $version,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $holdsChatFile,
        public readonly Option $systemVersion,
        public readonly array $inProgressScreens,
        public readonly Option $inProgressUntil,
        #[RelatedResourceOf(ArtifactVersion::class)]
        public readonly Option $versions,
    ) {}
}
