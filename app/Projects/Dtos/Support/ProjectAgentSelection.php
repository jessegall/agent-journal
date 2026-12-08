<?php

declare(strict_types=1);

namespace App\Projects\Dtos\Support;

/**
 * An agent's records in one project, as a caller asks for them.
 */
final readonly class ProjectAgentSelection
{
    public function __construct(public string $projectId, public string $agentId) {}
}
