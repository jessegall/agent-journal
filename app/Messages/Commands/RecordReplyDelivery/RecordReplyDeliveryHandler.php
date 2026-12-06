<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordReplyDelivery;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Message\MessageParticipants;
use App\Resolvers\Messages\MessageHandlingResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;

final readonly class RecordReplyDeliveryHandler implements CommandHandler
{
    public function __construct(
        private MessageParticipants $participants,
        private ServerClock $clock,
        #[Resolver(lock: true)]
        private MessageHandlingResolver $messageHandlingResolver,
        #[Resolver]
        private MessageResolver $messageResolver,
    ) {}

    public function handle(RecordReplyDeliveryCommand $command): void
    {
        $message = $this->messageResolver->ofId($command->messageId)->locked()->one()->resolve();
        $grant = $this->messageHandlingResolver->ofReader($message->id, $command->reader)->optional()->resolve()->getOrElse(null);

        if ($grant === null || $grant->delivered_at !== null) {
            return;
        }

        $reader = $this->participants->reader($command->reader);
        $found = $this->messageResolver->grantedReply($reader, $message->inbox_id, $message->id)->optional()->resolve();

        if ($found->isDefined()) {
            $eligible = $found->get();
            $grant->markDelivered($this->clock->now());
        }
    }
}
