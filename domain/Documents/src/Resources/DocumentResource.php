<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesCreator;
use App\Records\Concerns\IncludesNumberFields;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Records\RecordNumber;
use Domain\Documents\Enums\AttentionStatus;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class DocumentResource extends Resource
{
    use IncludesCreator;
    use IncludesNumberFields;
    use IncludesRecordMetadata;

    public function __construct(
        #[Ulid]
        public readonly string|null $projectId,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        #[Hidden]
        public readonly ActorReference $creator,
        public readonly AttentionStatus $attention,
        #[Ulid]
        public readonly string|null $currentRevisionId,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
