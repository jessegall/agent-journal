<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordReplyDelivery;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Message\MessageParticipants;
use App\Messages\Models\Message;
use App\Messages\Models\MessageHandling;
use App\Support\Time\Contracts\ServerClock;

final readonly class RecordReplyDeliveryHandler implements CommandHandler
{
    public function __construct(private MessageParticipants $participants, private ServerClock $clock) {}

    public function handle(RecordReplyDeliveryCommand $command): void
    {
        $message = Message::locked()->findOrFail($command->messageId);
        $grant = MessageHandling::findLockedOfReader($message->id, $command->reader);

        if ($grant === null || $grant->delivered_at !== null) {
            return;
        }

        $reader = $this->participants->reader($command->reader);
        $eligible = Message::findGrantedReply($reader, $message->inbox_id, $message->id);

        if ($eligible !== null) {
            $grant->markDelivered($this->clock->now());
        }
    }
}
