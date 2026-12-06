<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Docker\Concerns\NamesItsDockerfile;
use App\Drivers\Concerns\RunsInContainers;
use App\Drivers\Contracts\RoutineContainerDriver;
use App\Drivers\DriverKey;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Enums\SignInCodeDirection;

/**
 * Claude Code as an agent's driver: its image is the base agent image with Claude Code and its settings, and it
 * answers one message in print mode with the chosen model and effort, continuing the agent's latest native session.
 */
final readonly class ClaudeDriver implements RoutineContainerDriver
{
    use NamesItsDockerfile;
    use RunsInContainers;

    /**
     * The name of Claude Code's credentials file, in its folder and in an account's.
     */
    public const string CREDENTIALS_FILE = '.credentials.json';

    /**
     * The name of the file an account signed in by API key keeps its key in.
     */
    public const string API_KEY_FILE = 'api-key';

    public function key(): DriverKey
    {
        return DriverKey::fromString('claude');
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
        return MarkTone::Brand;
    }

    public function signInProtocols(): array
    {
        return [
            new ClaudeSignIn(),
            new ClaudeTokenSignIn(),
            new ClaudeKeySignIn(),
        ];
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
        $key = self::ACCOUNT_FOLDER.'/'.self::API_KEY_FILE;

        $command = [
            'claude',
            '--print',
            $run->prompt,
            '--model',
            $run->model,
            '--effort',
            $run->effort,
        ];

        $command = $run->continues ? [
            ...$command,
            '--continue',
        ] : $command;

        // An account signed in by API key keeps the key beside empty credentials; Claude Code reads it from its
        // environment.
        return [
            'sh',
            '-c',
            "[ -s {$key} ] && export ANTHROPIC_API_KEY=\"\$(cat {$key})\"; exec \"\$@\"",
            'claude',
            ...$command,
        ];
    }

    public function credentialsFile(): string
    {
        return '/home/agent/.claude/'.self::CREDENTIALS_FILE;
    }

    public function skillsFolder(): string
    {
        return '/home/agent/.claude/skills';
    }

    /**
     * Whether its hooks report a skill it loaded: its Skill tool loads a handed skill whole and its hook reports it.
     */
    public function reportsSkillReads(): bool
    {
        return true;
    }

    public function signInCode(): SignInCodeDirection
    {
        return SignInCodeDirection::PasteBack;
    }

    public function models(): array
    {
        return [
            'haiku',
            'sonnet',
            'opus',
            'fable',
        ];
    }

    public function efforts(): array
    {
        return [
            'low',
            'medium',
            'high',
        ];
    }

    public function defaultEffort(): string
    {
        return 'medium';
    }
}
