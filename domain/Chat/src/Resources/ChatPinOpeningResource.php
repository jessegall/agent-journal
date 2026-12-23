<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Chat\Models\ChatPin;
use Illuminate\Support\Carbon;

/**
 * When an actor last opened a pin.
 */
#[Generated('resource-shapes')]
final class ChatPinOpeningResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $chatPinId
     * @param  string  $actorId
     * @param  Carbon  $openedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ChatPinResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $chatPinId,
        public readonly string $actorId,
        public readonly Carbon $openedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ChatPin::class)]
        public readonly Option $root,
    ) {}
}
