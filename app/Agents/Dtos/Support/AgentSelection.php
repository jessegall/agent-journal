<?php

declare(strict_types=1);

namespace App\Agents\Dtos\Support;

/**
 * The agent a caller asks about, by its id.
 *
 * @deprecated
 */
final readonly class AgentSelection
{
    public function __construct(public string $agentId) {}
}
