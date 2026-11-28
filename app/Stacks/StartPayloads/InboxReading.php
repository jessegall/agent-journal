<?php

declare(strict_types=1);

namespace App\Stacks\StartPayloads;

use App\Stacks\Contracts\StartPayload;

/**
 * An agent's reading of one inbox: the inbox it reads and the agent that reads it.
 */
final readonly class InboxReading implements StartPayload
{
    public function __construct(public string $inboxId, public string $agentId) {}
}
