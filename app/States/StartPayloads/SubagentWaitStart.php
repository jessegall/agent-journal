<?php

declare(strict_types=1);

namespace App\States\StartPayloads;

use App\States\Contracts\StartPayload;

/**
 * What a parent's wait on its delegated jobs starts from: the parent and the jobs it waits on.
 */
final readonly class SubagentWaitStart implements StartPayload
{
    /**
     * @param  list<string>  $jobIds
     */
    public function __construct(public string $agentId, public array $jobIds) {}
}
