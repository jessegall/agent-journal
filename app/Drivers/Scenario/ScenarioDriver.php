<?php

declare(strict_types=1);

namespace App\Drivers\Scenario;

use App\Docker\Concerns\NamesItsDockerfile;
use App\Drivers\Concerns\RunsInContainers;
use App\Drivers\Contracts\RoutineContainerDriver;
use App\Drivers\DriverKey;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Enums\SignInCodeDirection;

/**
 * Replays recorded hooks in a normal agent container without using a model provider.
 */
final readonly class ScenarioDriver implements RoutineContainerDriver
{
    use NamesItsDockerfile;
    use RunsInContainers;

    public const string KEY = 'scenario';

    public const string CREDENTIALS_FILE = 'scenario.json';

    public function key(): DriverKey
    {
        return DriverKey::fromString(self::KEY);
    }

    public function label(): string
    {
        return 'Scenario replay';
    }

    public function markUrl(): string
    {
        return '/favicon.svg';
    }

    public function markTone(): MarkTone
    {
        return MarkTone::CurrentColor;
    }

    public function signInProtocols(): array
    {
        return [new ScenarioSignIn()];
    }

    public function signInCode(): SignInCodeDirection
    {
        return SignInCodeDirection::Outgoing;
    }

    public function models(): array
    {
        return [
            'scenario-standard',
            'scenario-detailed',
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

    public function reportsSkillReads(): bool
    {
        return true;
    }

    public function name(): string
    {
        return 'journal-agent-scenario';
    }

    public function dockerfile(): string
    {
        return __DIR__.'/resources/Dockerfile';
    }

    public function command(AgentRun $run): array
    {
        return [
            '/usr/local/bin/journal-scenario',
            $run->session,
            $run->model,
            $run->effort,
            $run->continues ? 'resume' : 'startup',
            $run->prompt,
        ];
    }

    public function credentialsFile(): string
    {
        return '/home/agent/.scenario/'.self::CREDENTIALS_FILE;
    }

    public function skillsFolder(): string
    {
        return '/home/agent/.scenario/skills';
    }
}
