<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesActorFields;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Scripts\Enums\ScriptRunStatus;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Domain\Scripts\Resources\ScriptStepResource;

/**
 * A script run as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptRunResource extends Resource
{
    use IncludesActorFields;
    use IncludesRecordMetadata;

    /**
     * @param  Collection<int, ScriptStepResource>  $results
     */
    public function __construct(
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly string $work,
        public readonly StartProfileKey $profileKey,
        public readonly int $profileRevision,
        public readonly string $triggerReference,
        public readonly ScriptRunStatus $status,
        public readonly int $cursor,
        public readonly int|null $generation,
        public readonly int $unchangedReturns,
        public readonly string|null $message,
        public readonly int $sequence,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[DataCollectionOf(ScriptStepResource::class)]
        public readonly Collection $results = new Collection(),
    ) {}
}
