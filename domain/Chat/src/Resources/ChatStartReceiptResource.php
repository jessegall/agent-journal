<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Chat\Enums\ChatStartAction;
use Illuminate\Support\Carbon;

/**
 * The chat a request with a key started.
 */
#[Generated('resource-shapes')]
final class ChatStartReceiptResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $agentActorId
     * @param  string  $inboxId
     * @param  ChatStartAction  $action
     * @param  string  $keyDigest
     * @param  string  $inputDigest
     * @param  Option<string>  $placement
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $agentActorId,
        public readonly string $inboxId,
        public readonly ChatStartAction $action,
        public readonly string $keyDigest,
        public readonly string $inputDigest,
        public readonly Option $placement,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
