<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A reader revision as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ReaderRevisionResource extends Resource
{
    use IncludesActorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $shellRequestId,
        public readonly int $declarationRevision,
        public readonly string $operation,
        public readonly string $contractLabel,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
