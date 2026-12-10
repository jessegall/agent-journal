<?php

declare(strict_types=1);

namespace Domain\Problems\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Problems\Models\Problem;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A problem ignore as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemIgnoreResource extends Resource
{
    use IncludesActorFields;

    /**
     * @param  RelatedResource<ProblemResource>  $problem
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $problemId,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly string $fingerprint,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(Problem::class)]
        public readonly RelatedResource $problem = new RelatedResource(),
    ) {}
}
