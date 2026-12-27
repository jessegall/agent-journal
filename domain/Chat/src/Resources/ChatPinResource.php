<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use Domain\Chat\Models\ChatPinOpening;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A pin at the top of a chat, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ChatPinResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  string  $text
     * @param  string  $destination
     * @param  Carbon  $pinnedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, ChatPinOpeningResource>  $openings
     */
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorId,
        public readonly string $text,
        public readonly string $destination,
        public readonly Carbon $pinnedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ChatPinOpening::class)]
        #[DataCollectionOf(ChatPinOpeningResource::class)]
        public readonly Collection $openings,
    ) {}
}
