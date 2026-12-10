<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Models\ProfileDraftRevision;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile draft as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileDraftResource extends Resource
{
    /**
     * @param  RelatedResource<ProfileDraftRevisionResource>  $currentRevision
     * @param  Collection<int, ProfileDraftEditResource>  $edits
     * @param  Collection<int, ProfileDraftRevisionResource>  $revisions
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly StartProfileKey $profileKey,
        public readonly int $revision,
        public readonly int $workingVersion,
        #[Ulid]
        public readonly string|null $currentRevisionId,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
        public readonly int $settingsVersion = 0,
        public readonly int|null $baseActiveRevision = null,
        public readonly ProfileSettingsData|null $settingsDraft = null,
        #[RelatedResourceOf(ProfileDraftRevision::class)]
        public readonly RelatedResource $currentRevision = new RelatedResource(),
        #[DataCollectionOf(ProfileDraftEditResource::class)]
        public readonly Collection $edits = new Collection(),
        #[DataCollectionOf(ProfileDraftRevisionResource::class)]
        public readonly Collection $revisions = new Collection(),
    ) {}
}
