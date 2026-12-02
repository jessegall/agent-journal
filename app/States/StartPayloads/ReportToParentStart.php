<?php

declare(strict_types=1);

namespace App\States\StartPayloads;

use App\States\Contracts\StartPayload;

/**
 * What a child's duty to report on its delegated job starts from: the job and the child.
 */
final readonly class ReportToParentStart implements StartPayload
{
    public function __construct(public string $jobId, public string $agentId) {}
}
