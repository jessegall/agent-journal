<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Carbon;

/**
 * What one member did with a message.
 */
#[Generated('resource-shapes')]
final class MessageReceiptResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $messageId
     * @param  string  $actorId
     * @param  Option<string>  $lastRunId
     * @param  Option<string>  $lastTurnId
     * @param  Option<string>  $replyId
     * @param  Carbon  $firstReadAt
     * @param  Option<string>  $settledAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<DriverRunResource>  $lastRun
     * @param  Option<MessageResource>  $reply
     * @param  Option<MessageResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $messageId,
        public readonly string $actorId,
        public readonly Option $lastRunId,
        public readonly Option $lastTurnId,
        public readonly Option $replyId,
        public readonly Carbon $firstReadAt,
        public readonly Option $settledAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(DriverRun::class)]
        public readonly Option $lastRun,
        #[RelatedResourceOf(Message::class)]
        public readonly Option $reply,
        #[RelatedResourceOf(Message::class)]
        public readonly Option $root,
    ) {}
}
