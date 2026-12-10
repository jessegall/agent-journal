<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Domain\Chat\Models\Chat;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dock entry as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class DockEntryResource extends Resource
{
    /**
     * @param  RelatedResource<ChatResource>  $chat
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $chatId,
        public readonly string $dockableType,
        #[Ulid]
        public readonly string $dockableId,
        public readonly string $presentation,
        public readonly string $assignedByType,
        #[Ulid]
        public readonly string $assignedById,
        public readonly CarbonImmutable $assignedAt,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(Chat::class)]
        public readonly RelatedResource $chat = new RelatedResource(),
    ) {}
}
