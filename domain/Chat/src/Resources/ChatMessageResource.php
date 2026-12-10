<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesAuthorFields;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use Domain\Chat\Enums\ChatMessageType;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat message as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ChatMessageResource extends Resource
{
    use IncludesAuthorFields;
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<InboxResource>  $inbox
     */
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
        #[RelatedResourceOf(Inbox::class)]
        public readonly RelatedResource $inbox = new RelatedResource(),
    ) {}
}
