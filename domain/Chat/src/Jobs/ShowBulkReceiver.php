<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use Domain\Chat\Entries\BulkMessageReader;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\BulkReceiverSender;

/**
 * Sends an agent that was added to a message to several agents to the open pages of the chat with its card.
 */
#[DisplayOnly]
final readonly class ShowBulkReceiver implements Job
{
    /**
     * @param  string  $markId  the mark on the card
     */
    public function __construct(public string $markId) {}

    /**
     * Sends its line; nothing for a mark or a message that is gone.
     */
    public function handle(BulkMessageReader $bulkMessages, BulkReceiverSender $sender): void
    {
        $marks = ChatMark::query()->whereKey([$this->markId])->get();
        $receivers = $bulkMessages->receiversOn($marks);

        foreach ($marks as $mark) {
            foreach (Option::fromArraysValue($receivers, $mark->id) as $receiver) {
                $sender->send($mark->inbox_id, $mark->bulkId(), $receiver);
            }
        }
    }
}
