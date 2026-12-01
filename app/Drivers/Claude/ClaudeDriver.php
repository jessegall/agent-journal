<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Values\AgentRun;

/**
 * Claude Code as an agent's program: its image is the base agent image with Claude Code and its settings, and it
 * answers one message in print mode with the chosen model and effort.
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

    public function command(AgentRun $run): array
    {
        return ['claude', '--print', $run->prompt, '--model', $run->model, '--effort', $run->effort];
    }

    public function environment(AgentRun $run): array
    {
        return ['CLAUDE_CODE_OAUTH_TOKEN' => $run->credential];
    }
}
