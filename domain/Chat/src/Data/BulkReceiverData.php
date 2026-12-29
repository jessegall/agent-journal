<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Domain\Chat\Entries\Dto\BulkReceiver;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the agents a message went to at once, as its line on the card.
 */
#[TypeScript]
final class BulkReceiverData extends JournalData
{
    /**
     * @param  string  $messageId  its own message
     * @param  ChatAuthorData  $author
     * @param  MessageDeliveryData  $delivery  how far the message came
     * @param  string  $href  where the talk with the agent opens beside the chat
     */
    public function __construct(
        #[Ulid]
        public readonly string $messageId,
        public readonly ChatAuthorData $author,
        public readonly MessageDeliveryData $delivery,
        public readonly string $href,
    ) {}

    /**
     * The line of the receiver, who shows as the author.
     */
    public static function ofReceiver(BulkReceiver $receiver, ChatAuthorData $author): self
    {
        $delivery = MessageDeliveryData::of($receiver->delivery);

        return new self($receiver->message->id, $author, $delivery, $receiver->href);
    }
}
