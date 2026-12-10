<?php

declare(strict_types=1);

namespace App\Deprecated\States\StartPayloads;

use App\Messages\Models\Message;
use App\Deprecated\States\Contracts\StartPayload;

/**
 * A message an agent read and now answers: the message and the agent that answers it.
 *
 * @deprecated
 */
final readonly class ReplyMessageStart implements StartPayload
{
    public function __construct(public Message $message, public string $agentId) {}
}
