<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Entries\BulkMessageReader;
use Domain\Chat\Support\BulkReceiverSender;
use Domain\Core\Inboxes\Events\BulkDeliveryChanged;
use Override;

/**
 * Sends how far a message to several agents came to one of them, so its line on the card changes and nothing else.
 */
#[DisplayOnly]
final readonly class ShowBulkDelivery implements NewestDisplay
{
    public function __construct(private BulkMessageReader $bulkMessages, private BulkReceiverSender $sender) {}

    /**
     * Sends the line of that agent; nothing for a message no chat shows on a card.
     */
    public function handle(BulkDeliveryChanged $changed): void
    {
        foreach ($this->bulkMessages->chatIdOf(new Some($changed->bulkId)) as $chatId) {
            foreach ($this->bulkMessages->receiverOf($changed->bulkId, $changed->messageId) as $receiver) {
                $this->sender->send($chatId, $changed->bulkId, $receiver);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function shownBy(object $event): Option
    {
        if ($event instanceof BulkDeliveryChanged) {
            return new Some($event->messageId);
        }

        return new None();
    }
}
