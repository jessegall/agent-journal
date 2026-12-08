<?php

declare(strict_types=1);

namespace App\Messages\Commands\RetryDelivery;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Inboxes\Policies\InboxPolicy;
use App\Messages\MessageCommand;

/**
 * The sender of a message whose delivery failed queues it again: its failure and reason are cleared, and it waits for
 * its agent as a new message does.
 *
 * @extends MessageCommand<null>
 */
#[HandledBy(RetryDeliveryHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::SendMessages)]
final readonly class RetryDeliveryCommand extends MessageCommand
{
    public function __construct(public string $inboxId, public string $messageId) {}
}
