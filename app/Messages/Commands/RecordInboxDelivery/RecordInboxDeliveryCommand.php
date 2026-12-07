<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordInboxDelivery;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Messages\MessageCommand;

/**
 * Marks the unread messages a live inbox reader fetched as delivered.
 *
 * @extends MessageCommand<null>
 */
#[HandledBy(RecordInboxDeliveryHandler::class)]
final readonly class RecordInboxDeliveryCommand extends MessageCommand
{
    /**
     * @param  list<string>  $messageIds
     */
    public function __construct(
        public string $inboxId,
        public array $messageIds,
        public ActorReference $reader,
    ) {}
}
