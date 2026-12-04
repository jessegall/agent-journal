<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordInboxDelivery;

use App\Actors\ActorReference;
use App\Bus\Command;

/**
 * Marks the unread messages a live inbox reader fetched as delivered.
 *
 * @extends Command<null>
 */
final readonly class RecordInboxDeliveryCommand extends Command
{
    /**
     * @param  list<string>  $messageIds
     */
    public function __construct(
        public string $inboxId,
        public ActorReference $reader,
        public array $messageIds,
    ) {}
}
