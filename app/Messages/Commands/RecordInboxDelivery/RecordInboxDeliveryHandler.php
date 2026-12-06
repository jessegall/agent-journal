<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordInboxDelivery;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Message\MessageParticipants;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;

final readonly class RecordInboxDeliveryHandler implements CommandHandler
{
    public function __construct(
        private MessageParticipants $participants,
        private ServerClock $clock,
        #[Resolver(lock: true)]
        private MessageResolver $messageResolver,
    ) {}

    public function handle(RecordInboxDeliveryCommand $command): void
    {
        $reader = $this->participants->reader($command->reader);
        $page = $this->messageResolver->unreadInInboxAmong($command->inboxId, $reader, $command->messageIds)->many()->resolve();
        $at = $this->clock->now();

        foreach ($page as $message) {
            $message->markDelivered($at);
        }
    }
}
