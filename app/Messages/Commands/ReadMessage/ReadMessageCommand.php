<?php

declare(strict_types=1);

namespace App\Messages\Commands\ReadMessage;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Messages\MessageCommand;
use App\Messages\Policies\MessagePolicy;
use App\Messages\ShownMessage;

/**
 * Reads one message of an inbox the actor is attached to and records the read.
 *
 * @extends MessageCommand<ShownMessage>
 */
#[Authorize(MessagePolicy::class, AccessType::Read)]
final readonly class ReadMessageCommand extends MessageCommand
{
    public function __construct(public string $messageId) {}
}
