<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Actors\Resources\ActorResource;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitChoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What a profile chose as it is sent out: whose it is and its versions, never its draft or keys.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitSelectionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $profileId
     * @param  Option<string>  $draftActorId
     * @param  int  $version
     * @param  int  $appliedVersion
     * @param  list<string>  $appliedKeys
     * @param  Option<ToolkitManifestData>  $draft
     * @param  Option<string>  $draftAt
     * @param  Option<string>  $lastProvider
     * @param  Option<string>  $retiredAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  list<string>  $arrangement
     * @param  Option<string>  $appliedDigest
     * @param  Collection<int, ToolkitBuildResource>  $appliedBuilds
     * @param  Collection<int, ToolkitChoiceResource>  $choices
     * @param  Option<ActorResource>  $draftActor
     * @param  Option<ToolkitChoiceResource>  $latestChoice
     * @param  Option<ProfileResource>  $profile
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $profileId,
        public readonly Option $draftActorId,
        public readonly int $version,
        public readonly int $appliedVersion,
        public readonly array $appliedKeys,
        public readonly Option $draft,
        public readonly Option $draftAt,
        public readonly Option $lastProvider,
        public readonly Option $retiredAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly array $arrangement,
        public readonly Option $appliedDigest,
        #[RelatedResourceOf(ToolkitBuild::class)]
        #[DataCollectionOf(ToolkitBuildResource::class)]
        public readonly Collection $appliedBuilds,
        #[RelatedResourceOf(ToolkitChoice::class)]
        #[DataCollectionOf(ToolkitChoiceResource::class)]
        public readonly Collection $choices,
        #[RelatedResourceOf(Actor::class)]
        public readonly Option $draftActor,
        #[RelatedResourceOf(ToolkitChoice::class)]
        public readonly Option $latestChoice,
        #[RelatedResourceOf(Profile::class)]
        public readonly Option $profile,
    ) {}
}
