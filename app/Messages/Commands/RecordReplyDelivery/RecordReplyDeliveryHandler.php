<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordReplyDelivery;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\MessageHandling;
use App\Resolvers\Messages\MessageHandlingResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;

final readonly class RecordReplyDeliveryHandler implements CommandHandler
{
    /**
     * @param  MessageHandlingResolver<MessageHandling>  $handling
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private MessageHandlingResolver $handling,

        #[Resolver]
        private MessageResolver $message,

        // ----------[ Dependencies ]----------

        private MessageParticipantSource $participants,
        private ServerClock $clock,

    ) {}

    public function handle(RecordReplyDeliveryCommand $command): void
    {
        $message = $this->message->ofId($command->messageId)->locked()->one()->resolve();
        $found = $this->handling->forMessageAndReader($message->id, $command->reader)->optional()->resolve();
        $undelivered = $found->filter(static fn (MessageHandling $handling) => $handling->delivered_at === null);

        if ($undelivered->isEmpty()) {
            return;
        }

        $grant = $undelivered->get();

        $reader = $this->participants->reader($command->reader);
        $found = $this->message->grantedUnansweredInInboxWithId($reader, $message->inbox_id, $message->id)->optional()->resolve();

        if ($found->isDefined()) {
            $eligible = $found->get();
            $grant->markDelivered($this->clock->now());
        }
    }
}
