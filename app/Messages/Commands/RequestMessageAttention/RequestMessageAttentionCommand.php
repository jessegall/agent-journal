<?php

declare(strict_types=1);

namespace App\Messages\Commands\RequestMessageAttention;

use App\Actors\ActorReference;
use App\Bus\Command;

/**
 * Requests an agent's attention after a message is sent.
 *
 * @extends Command<null>
 */
final readonly class RequestMessageAttentionCommand extends Command
{
    public function __construct(
        public ActorReference $agent,
        public string $messageId,
    ) {}
}
