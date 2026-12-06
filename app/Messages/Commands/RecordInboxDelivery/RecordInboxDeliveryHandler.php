<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordInboxDelivery;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Time\Contracts\ServerClock;

final readonly class RecordInboxDeliveryHandler implements CommandHandler
{
    /**
     * @param  MessageResolver<Message>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private MessageResolver $message,

        // ----------[ Dependencies ]----------

        private MessageParticipantSource $participants,
        private ServerClock $clock,

    ) {}

    public function handle(RecordInboxDeliveryCommand $command): void
    {
        $reader = $this->participants->reader($command->reader);
        $page = $this->message->unreadInInboxAmong($command->inboxId, $reader, $command->messageIds)->many()->resolve();
        $at = $this->clock->now();

        foreach ($page as $message) {
            $message->markDelivered($at);
        }
    }
}
