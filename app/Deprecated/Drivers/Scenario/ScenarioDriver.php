<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Scenario;

use App\Engine\Docker\Concerns\NamesItsDockerfile;
use App\Deprecated\Drivers\Concerns\RunsInContainers;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Drivers\Dtos\DriverContext;
use App\Deprecated\Drivers\Dtos\DriverFrame;
use App\Deprecated\Drivers\Dtos\DriverInput;
use App\Deprecated\Drivers\Enums\MarkTone;
use App\Deprecated\Drivers\Enums\SignInCodeDirection;
use App\Deprecated\Drivers\Scenario\ScenarioSignIn;

/**
 * Replays recorded hooks in a normal agent container without using a model provider, kept between turns: its provider
 * reads open and prompt lines and writes the journal's driver frames as they are.
 *
 * @deprecated
 */
final readonly class ScenarioDriver implements ContainerDriver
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

    public function accountProvider(): string
    {
        return 'Scenario';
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

    public function protocolCommand(DriverContext $context): array
    {
        return [
            '/usr/local/bin/journal-scenario',
            $context->resumeId,
            $context->model,
            $context->effort,
            $context->isResumed ? 'resume' : 'startup',
        ];
    }

    public function open(DriverContext $context): array
    {
        return [DriverInput::json(['type' => 'open'])];
    }

    public function prompt(string $prompt, DriverContext $context): DriverInput
    {
        return DriverInput::json(['type' => 'prompt', 'prompt' => $prompt]);
    }

    public function receive(string $line, DriverContext $context): array
    {
        return [DriverFrame::from(json_decode($line, true, flags: JSON_THROW_ON_ERROR))];
    }

    public function interrupt(DriverContext $context, string $providerTurnId): DriverInput
    {
        return DriverInput::json(['type' => 'interrupt']);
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
