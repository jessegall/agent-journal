<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Chat\Data\ChatMarkDetailData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A chat mark as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ChatMarkResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  Option<string>  $toolCallId
     * @param  Option<string>  $answerMessageId
     * @param  Option<string>  $runId
     * @param  Option<string>  $processId
     * @param  ChatMarkType  $type
     * @param  string  $subject
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $icon
     * @param  list<ChatMarkDetailData>  $details
     * @param  Option<string>  $owner
     * @param  Option<string>  $markKey
     * @param  int  $version
     * @param  Option<string>  $occurrence
     * @param  Option<string>  $preview
     * @param  Option<MessageResource>  $answerMessage
     * @param  Option<InboxResource>  $inbox
     * @param  Option<ProcessResource>  $process
     * @param  Option<DriverRunHookCallResource>  $toolCall
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $actorId,
        public readonly Option $toolCallId,
        public readonly Option $answerMessageId,
        public readonly Option $runId,
        public readonly Option $processId,
        public readonly ChatMarkType $type,
        public readonly string $subject,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $icon,
        #[DataCollectionOf(ChatMarkDetailData::class)]
        public readonly array $details,
        public readonly Option $owner,
        public readonly Option $markKey,
        public readonly int $version,
        public readonly Option $occurrence,
        public readonly Option $preview,
        #[RelatedResourceOf(Message::class)]
        public readonly Option $answerMessage,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $inbox,
        #[RelatedResourceOf(Process::class)]
        public readonly Option $process,
        #[RelatedResourceOf(DriverRunHookCall::class)]
        public readonly Option $toolCall,
    ) {}
}
