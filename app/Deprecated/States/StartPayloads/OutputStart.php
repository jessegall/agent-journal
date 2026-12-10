<?php

declare(strict_types=1);

namespace App\Deprecated\States\StartPayloads;

use App\Deprecated\States\Contracts\StartPayload;

/**
 * An agent's numbered output: the run it went on as and the agent that waits on its result.
 *
 * @deprecated
 */
final readonly class OutputStart implements StartPayload
{
    public function __construct(public string $runId, public string $agentId, public int $number) {}
}
