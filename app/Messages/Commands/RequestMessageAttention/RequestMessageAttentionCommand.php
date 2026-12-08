<?php

declare(strict_types=1);

namespace App\Messages\Commands\RequestMessageAttention;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Messages\MessageCommand;

/**
 * Requests an agent's attention after a message is sent.
 *
 * @extends MessageCommand<null>
 */
#[HandledBy(RequestMessageAttentionHandler::class)]
final readonly class RequestMessageAttentionCommand extends MessageCommand
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public ActorReference $agent,
    ) {}
}
