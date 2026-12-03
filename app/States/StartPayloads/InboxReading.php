<?php

declare(strict_types=1);

namespace App\States\StartPayloads;

use App\States\Contracts\StartPayload;

/**
 * An agent's reading of one inbox: the inbox it reads and the agent that reads it.
 */
final readonly class InboxReading implements StartPayload
{
    public function __construct(public string $inboxId, public string $agentId, public bool $isRecovering = false) {}
}
