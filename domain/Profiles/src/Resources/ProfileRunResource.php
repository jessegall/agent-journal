<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesActorFields;
use Domain\Profiles\Enums\ProfileRunStatus;
use App\Sessions\Support\StartProfileKey;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile run as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProfileRunResource extends Resource
{
    use IncludesActorFields;
    use IncludesRecordMetadata;

    public function __construct(
        #[Hidden]
        public readonly ActorReference $actor,
        public readonly string $work,
        public readonly StartProfileKey $profileKey,
        public readonly int $profileRevision,
        public readonly string $triggerReference,
        public readonly ProfileRunStatus $status,
        public readonly int $cursor,
        public readonly int|null $generation,
        public readonly int $unchangedReturns,
        public readonly string|null $message,
        public readonly int $sequence,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
