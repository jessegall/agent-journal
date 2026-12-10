<?php

declare(strict_types=1);

namespace Domain\Comments\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesAuthorFields;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Comments\Models\CommentAnchor;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A comment as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class CommentResource extends Resource
{
    use IncludesAuthorFields;

    /**
     * @param  RelatedResource<CommentAnchorResource>  $anchor
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $targetType,
        #[Ulid]
        public readonly string $targetId,
        #[Hidden]
        public readonly ActorReference $author,
        public readonly string $body,
        public readonly string $submissionKey,
        public readonly CarbonImmutable $createdAt,
        #[RelatedResourceOf(CommentAnchor::class)]
        public readonly RelatedResource $anchor = new RelatedResource(),
    ) {}
}
