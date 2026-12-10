<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A pending agent message as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class PendingAgentMessageResource extends Resource
{
    use IncludesActorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly string $originType,
        #[Ulid]
        public readonly string $originId,
        public readonly bool $requestsAttention,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
