<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordInboxDelivery;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Message\MessageParticipants;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Time\Contracts\ServerClock;

final readonly class RecordInboxDeliveryHandler implements CommandHandler
{
    public function __construct(private MessageParticipants $participants, private ServerClock $clock) {}

    public function handle(RecordInboxDeliveryCommand $command): void
    {
        $reader = $this->participants->reader($command->reader);
        $page = MessageResolver::unreadPage($command->inboxId, $reader, $command->messageIds)->locked()->many()->resolve();
        $at = $this->clock->now();

        foreach ($page as $message) {
            $message->markDelivered($at);
        }
    }
}
