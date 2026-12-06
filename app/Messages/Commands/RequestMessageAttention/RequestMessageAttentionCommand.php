<?php

declare(strict_types=1);

namespace App\Messages\Commands\RequestMessageAttention;

use App\Actors\ActorReference;
use App\Messages\MessageCommand;

/**
 * Requests an agent's attention after a message is sent.
 *
 * @extends MessageCommand<null>
 */
final readonly class RequestMessageAttentionCommand extends MessageCommand
{
    public function __construct(
        public ActorReference $agent,
        public string $messageId,
    ) {}
}
