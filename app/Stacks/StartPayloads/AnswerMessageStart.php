<?php

declare(strict_types=1);

namespace App\Stacks\StartPayloads;

use App\Models\Messages\Message;
use App\Stacks\Contracts\StartPayload;

/**
 * A message an agent read and now answers: the message and the agent that answers it.
 */
final readonly class AnswerMessageStart implements StartPayload
{
    public function __construct(public Message $message, public string $agentId) {}
}
