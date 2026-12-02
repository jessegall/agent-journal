<?php

declare(strict_types=1);

namespace App\States\StartPayloads;

use App\States\Contracts\StartPayload;

/**
 * What a parent's wait on one delegated job starts from: the job and the parent.
 */
final readonly class SubagentStart implements StartPayload
{
    public function __construct(public string $jobId, public string $agentId) {}
}
