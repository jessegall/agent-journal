<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\MessageReaction;
use Domain\Core\Inboxes\Models\MessageReader;
use Domain\Core\Inboxes\Models\MessageReceipt;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A message as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class MessageResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  Option<string>  $repliesToMessageId
     * @param  Option<string>  $turnId
     * @param  Option<string>  $closingHookId
     * @param  int  $number
     * @param  string  $body
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<DriverRunHookCallResource>  $closingHook
     * @param  Collection<int, MessageReactionResource>  $reactions
     * @param  Collection<int, MessageReaderResource>  $readers
     * @param  Collection<int, MessageReceiptResource>  $receipts
     * @param  Option<MessageResource>  $repliesToMessage
     * @param  Option<InboxResource>  $root
     * @param  Collection<int, UploadResource>  $uploads
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $actorId,
        public readonly Option $repliesToMessageId,
        public readonly Option $turnId,
        public readonly Option $closingHookId,
        public readonly int $number,
        public readonly string $body,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(DriverRunHookCall::class)]
        public readonly Option $closingHook,
        #[RelatedResourceOf(MessageReaction::class)]
        #[DataCollectionOf(MessageReactionResource::class)]
        public readonly Collection $reactions,
        #[RelatedResourceOf(MessageReader::class)]
        #[DataCollectionOf(MessageReaderResource::class)]
        public readonly Collection $readers,
        #[RelatedResourceOf(MessageReceipt::class)]
        #[DataCollectionOf(MessageReceiptResource::class)]
        public readonly Collection $receipts,
        #[RelatedResourceOf(Message::class)]
        public readonly Option $repliesToMessage,
        #[RelatedResourceOf(Inbox::class)]
        public readonly Option $root,
        #[RelatedResourceOf(Upload::class)]
        #[DataCollectionOf(UploadResource::class)]
        public readonly Collection $uploads,
    ) {}

    /**
     * The notice that says the message is sent.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('inboxes.message_resource.action_notice', ['number' => $this->number]);
    }
}
