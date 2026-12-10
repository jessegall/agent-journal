<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Resources;

use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Notifications\Resources\NotificationChangeResource;
use App\Deprecated\Notifications\Resources\NotificationReceiptResource;

/**
 * A notification scope as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class NotificationScopeResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  Collection<int, NotificationChangeResource>  $changes
     * @param  Collection<int, NotificationReceiptResource>  $receipts
     */
    public function __construct(
        public readonly string $scopeKey,
        public readonly string $recipientType,
        #[Ulid]
        public readonly string $recipientId,
        public readonly int $nextSequence,
        public readonly int $mutationVersion,
        public readonly int $unreadCount,
        public readonly int|null $markAllThrough,
        public readonly int $markAllAfter,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[DataCollectionOf(NotificationChangeResource::class)]
        public readonly Collection $changes = new Collection(),
        #[DataCollectionOf(NotificationReceiptResource::class)]
        public readonly Collection $receipts = new Collection(),
    ) {}
}
