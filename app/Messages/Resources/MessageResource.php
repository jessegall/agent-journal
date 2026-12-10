<?php

declare(strict_types=1);

namespace App\Messages\Resources;

use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use App\Messages\Models\Message;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A message as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class MessageResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  Collection<int, MessageHandlingResource>  $handlings
     * @param  RelatedResource<InboxResource>  $inbox
     * @param  Collection<int, MessageReadEntryResource>  $reads
     * @param  Collection<int, MessageResource>  $replies
     * @param  RelatedResource<MessageResource>  $target
     * @param  Collection<int, UploadResource>  $uploads
     */
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $senderType,
        #[Ulid]
        public readonly string $senderId,
        public readonly string|null $driverKey,
        public readonly string $body,
        public readonly int $number,
        public readonly int $handlingRevision,
        public readonly CarbonImmutable|null $deliveredAt,
        public readonly CarbonImmutable|null $deliveryFailedAt,
        public readonly string|null $deliveryFailure,
        #[Ulid]
        public readonly string|null $targetMessageId,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[DataCollectionOf(MessageHandlingResource::class)]
        public readonly Collection $handlings = new Collection(),
        #[RelatedResourceOf(Inbox::class)]
        public readonly RelatedResource $inbox = new RelatedResource(),
        #[DataCollectionOf(MessageReadEntryResource::class)]
        public readonly Collection $reads = new Collection(),
        #[DataCollectionOf(MessageResource::class)]
        public readonly Collection $replies = new Collection(),
        #[RelatedResourceOf(Message::class)]
        public readonly RelatedResource $target = new RelatedResource(),
        #[DataCollectionOf(UploadResource::class)]
        public readonly Collection $uploads = new Collection(),
    ) {}
}
