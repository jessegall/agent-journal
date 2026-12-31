<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ResultFormat;
use Domain\Core\Agents;
use Domain\Core\Agents\Dto\AgentStatus;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * Gives how each of the agents stands in one inbox while it runs no turn, by its id.
 *
 * @extends ResultFormat<Collection<string, AgentStatus>>
 */
#[Bind(Agents\AgentStatuses::class)]
interface AgentStatuses extends ResultFormat
{
    /**
     * How they stand in the inbox.
     */
    public function inInbox(string $inboxId): self;
}
