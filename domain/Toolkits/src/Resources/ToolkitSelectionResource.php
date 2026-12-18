<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Actors\Resources\ActorResource;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Toolkits\Data\ToolkitManifestData;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What a profile chose as it is sent out: whose it is and its versions, never its draft or keys.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitSelectionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $profileId
     * @param  int  $version
     * @param  int  $appliedVersion
     * @param  list<string>  $appliedKeys
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  list<string>  $arrangement
     * @param  Option<ToolkitManifestData>  $draft
     * @param  Option<string>  $draftActorId
     * @param  Option<string>  $draftAt
     * @param  Option<string>  $lastProvider
     * @param  Option<string>  $retiredAt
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
        public readonly int $version,
        public readonly int $appliedVersion,
        public readonly array $appliedKeys,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly array $arrangement,
        public readonly Option $draft = new None(),
        public readonly Option $draftActorId = new None(),
        public readonly Option $draftAt = new None(),
        public readonly Option $lastProvider = new None(),
        public readonly Option $retiredAt = new None(),
        #[DataCollectionOf(ToolkitChoiceResource::class)]
        public readonly Collection $choices = new Collection(),
        public readonly Option $draftActor = new None(),
        public readonly Option $latestChoice = new None(),
        public readonly Option $profile = new None(),
    ) {}
}
