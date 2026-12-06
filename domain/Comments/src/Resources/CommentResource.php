<?php

declare(strict_types=1);

namespace Domain\Comments\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A comment as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class CommentResource extends Resource
{
    use IncludesAuthorFields;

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
    ) {}
}
