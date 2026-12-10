<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Records\Concerns\IncludesNumberFields;
use App\Deprecated\Records\Models\NumberGroup;
use App\Deprecated\Records\RecordNumber;
use App\Deprecated\Records\Resources\NumberGroupResource;
use App\Deprecated\Skills\Models\SkillRevision;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Skills\Resources\SkillRequestResource;
use App\Deprecated\Skills\Resources\SkillRevisionResource;

/**
 * A skill as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SkillResource extends Resource
{
    use IncludesNumberFields;

    /**
     * @param  RelatedResource<SkillRevisionResource>  $currentRevision
     * @param  RelatedResource<NumberGroupResource>  $numberGroup
     * @param  Collection<int, SkillRequestResource>  $requests
     * @param  Collection<int, SkillRevisionResource>  $revisions
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        public readonly string $key,
        public readonly string $ownerType,
        #[Ulid]
        public readonly string $ownerId,
        public readonly string|null $environment = null,
        public readonly CarbonImmutable|null $retiredAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(SkillRevision::class)]
        public readonly RelatedResource $currentRevision = new RelatedResource(),
        #[RelatedResourceOf(NumberGroup::class)]
        public readonly RelatedResource $numberGroup = new RelatedResource(),
        #[DataCollectionOf(SkillRequestResource::class)]
        public readonly Collection $requests = new Collection(),
        #[DataCollectionOf(SkillRevisionResource::class)]
        public readonly Collection $revisions = new Collection(),
    ) {}
}
