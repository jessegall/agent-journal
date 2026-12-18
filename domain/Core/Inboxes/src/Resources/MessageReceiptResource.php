<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;

/**
 * What one member did with a message.
 */
final class MessageReceiptResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $messageId
     * @param  string  $actorId
     * @param  Carbon  $firstReadAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $lastRunId
     * @param  Option<string>  $lastTurnId
     * @param  Option<string>  $answeredAt
     * @param  Option<string>  $answerId
     * @param  Option<MessageResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $messageId,
        public readonly string $actorId,
        public readonly Carbon $firstReadAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $lastRunId = new None(),
        public readonly Option $lastTurnId = new None(),
        public readonly Option $answeredAt = new None(),
        public readonly Option $answerId = new None(),
        public readonly Option $root = new None(),
    ) {}
}
