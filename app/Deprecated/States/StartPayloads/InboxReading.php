<?php

declare(strict_types=1);

namespace App\Deprecated\States\StartPayloads;

use App\Deprecated\States\Contracts\StartPayload;

/**
 * An agent's reading of one inbox: the inbox it reads and the agent that reads it.
 *
 * @deprecated
 */
final readonly class InboxReading implements StartPayload
{
    public function __construct(public string $inboxId, public string $agentId) {}
}
