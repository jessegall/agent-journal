<?php

declare(strict_types=1);

namespace App\Messages\Commands\RetryDelivery;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Messages\MessageCommand;
use App\Messages\Policies\MessagePolicy;

/**
 * The sender of a message whose delivery failed queues it again: its failure and reason are cleared, and it waits for
 * its agent as a new message does.
 *
 * @extends MessageCommand<null>
 */
#[Authorize(MessagePolicy::class, AccessType::Create)]
final readonly class RetryDeliveryCommand extends MessageCommand
{
    public function __construct(public string $messageId) {}
}
