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
 * A reader proof as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ReaderProofResource extends Resource
{
    use IncludesActorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $shellRequestId,
        #[Ulid]
        public readonly string $readerRevisionId,
        #[Ulid]
        public readonly string $ruleProposalRevisionId,
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
