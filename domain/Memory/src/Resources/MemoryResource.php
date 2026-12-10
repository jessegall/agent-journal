<?php

declare(strict_types=1);

namespace Domain\Memory\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Records\Models\NumberGroup;
use App\Records\Resources\NumberGroupResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A memory as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class MemoryResource extends Resource
{
    use IncludesActorFields;

    /**
     * @param  RelatedResource<NumberGroupResource>  $numberGroup
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $numberGroupId,
        public readonly int $number,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly string $text,
        public readonly int $weight,
        public readonly int $revision,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(NumberGroup::class)]
        public readonly RelatedResource $numberGroup = new RelatedResource(),
    ) {}
}
