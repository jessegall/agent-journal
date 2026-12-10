<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Resources;

use App\Deprecated\Notifications\Enums\NotificationSourceType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Notifications\Resources\NotificationReceiptResource;

/**
 * A notification occurrence as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class NotificationOccurrenceResource extends Resource
{
    /**
     * @param  Collection<int, NotificationReceiptResource>  $notificationReceipts
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $occurrenceKey,
        public readonly NotificationSourceType $sourceType,
        public readonly string $targetKey,
        public readonly string $targetId,
        public readonly CarbonImmutable|null $createdAt = null,
        #[DataCollectionOf(NotificationReceiptResource::class)]
        public readonly Collection $notificationReceipts = new Collection(),
    ) {}
}
