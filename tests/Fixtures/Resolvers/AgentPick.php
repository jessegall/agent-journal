<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

/**
 * The agent an entry picks, as a command would carry it.
 */
final readonly class AgentPick
{
    public function __construct(public string $agentId) {}
}
