<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A record settlement as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class RecordSettlementResource extends Resource
{
    use IncludesActorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $parentType,
        #[Ulid]
        public readonly string $parentId,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly string $reason,
        public readonly int|null $revisionNumber,
        public readonly CarbonImmutable $settledAt,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
