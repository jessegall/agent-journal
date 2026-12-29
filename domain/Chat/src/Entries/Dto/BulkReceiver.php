<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Dto;

use App\Engine\Data\JournalDto;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Core\Inboxes\Contracts\MessageContract;

/**
 * One of the agents a message went to at once, with its own message.
 */
final class BulkReceiver extends JournalDto
{
    /**
     * @param  string  $actorId  the agent
     * @param  MessageContract  $message
     * @param  MessageDelivery  $delivery  how far the message came
     * @param  string  $href  where the talk with the agent opens beside the chat, at the message
     */
    public function __construct(
        public readonly string $actorId,
        public readonly MessageContract $message,
        public readonly MessageDelivery $delivery,
        public readonly string $href,
    ) {}
}
