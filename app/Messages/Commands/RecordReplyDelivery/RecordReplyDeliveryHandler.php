<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordReplyDelivery;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Message\MessageParticipants;
use App\Messages\Models\Message;
use App\Resolvers\Messages\MessageHandlingResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Time\Contracts\ServerClock;

final readonly class RecordReplyDeliveryHandler implements CommandHandler
{
    public function __construct(private MessageParticipants $participants, private ServerClock $clock) {}

    public function handle(RecordReplyDeliveryCommand $command): void
    {
        $message = Message::locked()->findOrFail($command->messageId);
        $grant = MessageHandlingResolver::ofReader($message->id, $command->reader)->locked()->optional()->resolve()->getOrElse(null);

        if ($grant === null || $grant->delivered_at !== null) {
            return;
        }

        $reader = $this->participants->reader($command->reader);
        $eligible = MessageResolver::grantedReply($reader, $message->inbox_id, $message->id)->optional()->resolve()->getOrElse(null);

        if ($eligible !== null) {
            $grant->markDelivered($this->clock->now());
        }
    }
}
