<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\Contracts\AgentDriver;

/**
 * Claude Code as an agent's program: its image is the base agent image with Claude Code installed.
 */
final readonly class ClaudeDriver implements AgentDriver
{
    public function name(): string
    {
        return 'journal-agent-claude';
    }

    public function dockerfile(): string
    {
        return __DIR__.'/resources/Dockerfile';
    }
}
