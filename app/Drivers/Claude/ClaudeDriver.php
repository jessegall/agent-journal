<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Values\AgentRun;

/**
 * Claude Code as an agent's driver: its image is the base agent image with Claude Code and its settings, and it
 * answers one message in print mode with the chosen model and effort, continuing the agent's latest conversation.
 */
final readonly class ClaudeDriver implements AgentDriver
{
    /**
     * A setup token lasts a year and is never refreshed in the file, so the file names no end.
     */
    private const int NEVER_EXPIRES = 4102444800000;

    public function key(): string
    {
        return 'claude';
    }

    public function label(): string
    {
        return 'Claude Code';
    }

    public function markUrl(): string
    {
        return '/images/drivers/claude-code.svg';
    }

    public function markTone(): MarkTone
    {
        return MarkTone::Own;
    }

    public function loginLabel(): string
    {
        return 'Setup token from claude setup-token';
    }

    public function loginFileOf(string $login): string
    {
        return json_encode([
            'claudeAiOauth' => [
                'accessToken' => $login,
                'refreshToken' => null,
                'expiresAt' => self::NEVER_EXPIRES,
                'scopes' => ['user:inference'],
            ],
        ], JSON_THROW_ON_ERROR);
    }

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
        $command = ['claude', '--print', $run->prompt, '--model', $run->model, '--effort', $run->effort];

        return $run->continues ? [...$command, '--continue'] : $command;
    }

    public function credentialsFile(): string
    {
        return '/home/agent/.claude/.credentials.json';
    }

    public function skillsFolder(): string
    {
        return '/home/agent/.claude/skills';
    }
}
