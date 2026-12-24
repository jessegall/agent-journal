<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Chat\Data\ChatMarkDetailData;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Enums\ChatMarkType;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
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
     * @param  Option<string>  $replyMessageId
     * @param  Option<string>  $runId
     * @param  Option<string>  $processId
     * @param  ChatMarkType  $type
     * @param  Option<string>  $subject
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $icon
     * @param  list<ChatMarkDetailData>  $details
     * @param  Option<string>  $owner
     * @param  Option<string>  $markKey
     * @param  int  $version
     * @param  Option<string>  $occurrence
     * @param  Option<string>  $preview
     * @param  bool  $isInline
     * @param  Option<string>  $openedRecord
     * @param  Option<ChatSearchData>  $search
     * @param  Option<string>  $boxedInboxId
     * @param  Option<string>  $subagentMessageId
     */
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorId,
        public readonly Option $toolCallId,
        public readonly Option $replyMessageId,
        public readonly Option $runId,
        public readonly Option $processId,
        public readonly ChatMarkType $type,
        public readonly Option $subject,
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
        public readonly bool $isInline,
        public readonly Option $openedRecord,
        public readonly Option $search,
        public readonly Option $boxedInboxId,
        public readonly Option $subagentMessageId,
    ) {}
}
