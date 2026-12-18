<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Chat\Data\ChatMarkDetailData;
use Domain\Chat\Enums\ChatMarkType;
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
#[MapInputName(SnakeCaseMapper::class)]
final class ChatMarkResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  ChatMarkType  $type
     * @param  string  $subject
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  list<ChatMarkDetailData>  $details
     * @param  int  $version
     * @param  Option<string>  $icon
     * @param  Option<string>  $toolCallId
     * @param  Option<string>  $answerMessageId
     * @param  Option<string>  $owner
     * @param  Option<string>  $markKey
     * @param  Option<string>  $runId
     * @param  Option<string>  $occurrence
     * @param  Option<string>  $processId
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
        public readonly ChatMarkType $type,
        public readonly string $subject,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[DataCollectionOf(ChatMarkDetailData::class)]
        public readonly array $details,
        public readonly int $version,
        public readonly Option $icon = new None(),
        public readonly Option $toolCallId = new None(),
        public readonly Option $answerMessageId = new None(),
        public readonly Option $owner = new None(),
        public readonly Option $markKey = new None(),
        public readonly Option $runId = new None(),
        public readonly Option $occurrence = new None(),
        public readonly Option $processId = new None(),
        public readonly Option $preview = new None(),
        public readonly Option $answerMessage = new None(),
        public readonly Option $inbox = new None(),
        public readonly Option $process = new None(),
        public readonly Option $toolCall = new None(),
    ) {}
}
