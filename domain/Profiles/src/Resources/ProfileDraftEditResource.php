<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use Domain\Profiles\Models\ProfileDraft;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ProfileDraftEditResource extends Resource
{
    /**
     * @param  RelatedResource<ProfileDraftResource>  $draft
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $draftId,
        public readonly int $version,
        public readonly int $byteStart,
        public readonly string $before,
        public readonly string $after,
        #[RelatedResourceOf(ProfileDraft::class)]
        public readonly RelatedResource $draft = new RelatedResource(),
    ) {}
}
