<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Values\AgentRun;

/**
 * Codex as an agent's program: its image is the base agent image with Codex and its settings, and it answers one
 * message with exec, with the chosen model and reasoning effort; the container is its sandbox.
 */
final readonly class CodexDriver implements AgentDriver
{
    public function name(): string
    {
        return 'journal-agent-codex';
    }

    public function dockerfile(): string
    {
        return __DIR__.'/resources/Dockerfile';
    }

    public function command(AgentRun $run): array
    {
        return [
            'codex',
            'exec',
            '--model',
            $run->model,
            '--config',
            "model_reasoning_effort=\"{$run->effort}\"",
            '--dangerously-bypass-approvals-and-sandbox',
            '--dangerously-bypass-hook-trust',
            '--skip-git-repo-check',
            $run->prompt,
        ];
    }

    public function environment(AgentRun $run): array
    {
        return ['CODEX_API_KEY' => $run->credential];
    }
}
