<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use Domain\Core\Agents;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * Gives the newest tools each of the agents used for its work as a child agent, by its id, the newest first.
 *
 * @extends ResultFormat<Collection<string, list<DriverRunToolCall>>>
 */
#[Bind(Agents\WorkToolCalls::class)]
interface WorkToolCalls extends ResultFormat
{
    /**
     * Only the newest tool of each agent, or this many of them.
     */
    public function newest(int $count = 1): self;

    /**
     * Only the tool of the request, however long ago it was used; no tool for a request of another agent.
     */
    public function ofRequest(string $requestId): self;
}
