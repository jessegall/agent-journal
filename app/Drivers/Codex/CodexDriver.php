<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Docker\Concerns\NamesItsDockerfile;
use App\Drivers\AgentContainerAddress;
use App\Drivers\Concerns\RunsInContainers;
use App\Drivers\Contracts\RoutineContainerDriver;
use App\Drivers\DriverKey;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Enums\SignInCodeDirection;
use App\Mcp\Servers\BoostDocumentationServer;

/**
 * Codex as an agent's driver: its image is the base agent image with Codex and its settings, and it answers one
 * message with exec, with the chosen model and reasoning effort, resuming the agent's latest native session; the
 * container is its sandbox.
 */
final readonly class CodexDriver implements RoutineContainerDriver
{
    use NamesItsDockerfile;
    use RunsInContainers;

    /**
     * The name of Codex's login file, in its folder and in an account's.
     */
    public const string CREDENTIALS_FILE = 'auth.json';

    /**
     * Where Codex reads its skills inside the agent's container.
     */
    public const string SKILLS_FOLDER = '/home/agent/.codex/skills';

    public function key(): DriverKey
    {
        return DriverKey::fromString('codex');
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

    public function signInProtocols(): array
    {
        return [
            new CodexSignIn(),
            new CodexKeySignIn(),
        ];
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
        $exec = $run->continues ? [
            'codex',
            'exec',
            'resume',
            '--last',
        ] : [
            'codex',
            'exec',
        ];

        $boost = $this->boostSettings();

        return [
            ...$exec,
            '--model',
            $run->model,
            '--config',
            "model_reasoning_effort=\"{$run->effort}\"",
            '--dangerously-bypass-approvals-and-sandbox',
            '--dangerously-bypass-hook-trust',
            '--skip-git-repo-check',
            ...$boost,
            $run->prompt,
        ];
    }

    public function credentialsFile(): string
    {
        return '/home/agent/.codex/'.self::CREDENTIALS_FILE;
    }

    public function skillsFolder(): string
    {
        return self::SKILLS_FOLDER;
    }

    /**
     * Whether its hooks report a skill it loaded: no recorded build of it reports a skill it read.
     */
    public function reportsSkillReads(): bool
    {
        return false;
    }

    public function signInCode(): SignInCodeDirection
    {
        return SignInCodeDirection::Outgoing;
    }

    public function models(): array
    {
        return [
            'gpt-6-luna',
            'gpt-6.1-terra',
            'gpt-6.2-sol',
            'gpt-6.2-astra',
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

    /**
     * @return list<string>
     */
    private function boostSettings(): array
    {
        if (! BoostDocumentationServer::isAvailable()) {
            return [];
        }

        $url = AgentContainerAddress::JOURNAL_URL.BoostDocumentationServer::PATH;
        $server = 'mcp_servers.'.BoostDocumentationServer::SERVER_NAME;

        return [
            '--config',
            "{$server}.url=\"{$url}\"",
            '--config',
            $server.'.bearer_token_env_var="JOURNAL_TOKEN"',
        ];
    }
}
