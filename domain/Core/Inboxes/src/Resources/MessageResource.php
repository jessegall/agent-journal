<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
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
#[MapInputName(SnakeCaseMapper::class)]
final class MessageResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $body
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $repliesToMessageId
     * @param  Option<string>  $turnId
     * @param  Option<string>  $closingHookId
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
        public readonly int $number,
        public readonly string $body,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $repliesToMessageId = new None(),
        public readonly Option $turnId = new None(),
        public readonly Option $closingHookId = new None(),
        #[DataCollectionOf(MessageReactionResource::class)]
        public readonly Collection $reactions = new Collection(),
        #[DataCollectionOf(MessageReaderResource::class)]
        public readonly Collection $readers = new Collection(),
        #[DataCollectionOf(MessageReceiptResource::class)]
        public readonly Collection $receipts = new Collection(),
        public readonly Option $repliesToMessage = new None(),
        public readonly Option $root = new None(),
        #[DataCollectionOf(UploadResource::class)]
        public readonly Collection $uploads = new Collection(),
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
