<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Values\AgentRun;

/**
 * Codex as an agent's driver: its image is the base agent image with Codex and its settings, and it answers one
 * message with exec, with the chosen model and reasoning effort, resuming the agent's latest conversation; the
 * container is its sandbox.
 */
final readonly class CodexDriver implements AgentDriver
{
    public function key(): string
    {
        return 'codex';
    }

    public function label(): string
    {
        return 'Codex';
    }

    public function markUrl(): string
    {
        return '/images/drivers/codex.svg';
    }

    public function markTone(): MarkTone
    {
        return MarkTone::CurrentColor;
    }

    public function loginLabel(): string
    {
        return 'OpenAI API key';
    }

    public function loginFileOf(string $login): string
    {
        return json_encode(['OPENAI_API_KEY' => $login], JSON_THROW_ON_ERROR);
    }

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
        $exec = $run->continues ? ['codex', 'exec', 'resume', '--last'] : ['codex', 'exec'];

        return [
            ...$exec,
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

    public function credentialsFile(): string
    {
        return '/home/agent/.codex/auth.json';
    }

    public function skillsFolder(): string
    {
        return '/home/agent/.codex/skills';
    }
}
