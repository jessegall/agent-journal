<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesActorFields;
use App\Agents\Resources\ProfileResource;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Skills\Enums\SkillAccess;
use Domain\Profiles\Models\Profile;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile skill as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileSkillResource extends Resource
{
    use IncludesActorFields;
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<ProfileResource>  $profile
     */
    public function __construct(
        #[Ulid]
        public readonly string $profileId,
        public readonly string $skillKey,
        public readonly SkillAccess $access,
        #[Hidden]
        public readonly ActorReference $actor,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(Profile::class)]
        public readonly RelatedResource $profile = new RelatedResource(),
    ) {}
}
