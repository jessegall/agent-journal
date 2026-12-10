<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesAuthorFields;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;
use Domain\Profiles\Models\ProfileDraft;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile draft revision as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileDraftRevisionResource extends Resource
{
    use IncludesAuthorFields;

    /**
     * @param  RelatedResource<ProfileDraftResource>  $profile
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly StartProfileKey $profileKey,
        public readonly int $revision,
        #[Hidden]
        public readonly ActorReference $author,
        public readonly CarbonImmutable $createdAt,
        #[RelatedResourceOf(ProfileDraft::class)]
        public readonly RelatedResource $profile = new RelatedResource(),
    ) {}
}
