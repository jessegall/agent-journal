<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Domain\Chat\Enums\ChatMessageType;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat message as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ChatMessageResource extends Resource
{
    use IncludesAuthorFields;
    use IncludesRecordMetadata;

    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $sourceType,
        #[Ulid]
        public readonly string $sourceId,
        public readonly ChatMessageType $type,
        public readonly int $groupNumber,
        #[Hidden]
        public readonly ActorReference $author,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
