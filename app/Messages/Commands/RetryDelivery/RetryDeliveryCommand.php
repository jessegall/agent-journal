<?php

declare(strict_types=1);

namespace App\Messages\Commands\RetryDelivery;

use App\Messages\MessageCommand;

/**
 * The sender of a message whose delivery failed queues it again: its failure and reason are cleared, and it waits for
 * its agent as a new message does.
 *
 * @extends MessageCommand<null>
 *
 * @deprecated
 */
final readonly class RetryDeliveryCommand extends MessageCommand
{
    public function __construct(public string $inboxId, public string $messageId) {}
}
