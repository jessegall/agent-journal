<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesAuthorFields;
use App\Agents\Enums\ModelTier;
use App\Agents\Resources\ProfileResource;
use App\Messages\Enums\ReaderAction;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Profiles\Models\Profile;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile revision as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileRevisionResource extends Resource
{
    use IncludesAuthorFields;

    /**
     * @param  RelatedResource<ProfileResource>  $profile
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $profileId,
        public readonly int $revision,
        public readonly string|null $instructions,
        public readonly ModelTier $preferredTier,
        public readonly ReaderAction|null $messageWork,
        #[Hidden]
        public readonly ActorReference $author,
        public readonly CarbonImmutable $createdAt,
        public readonly string|null $label = null,
        public readonly string|null $description = null,
        #[RelatedResourceOf(Profile::class)]
        public readonly RelatedResource $profile = new RelatedResource(),
    ) {}
}
