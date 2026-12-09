<?php

declare(strict_types=1);

namespace Tests\Docker\Fixtures;

use App\Docker\Concerns\NamesItsDockerfile;
use App\Drivers\Concerns\RunsInContainers;
use App\Drivers\Concerns\ValidatesOfferedSettings;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverKey;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Enums\SignInCodeDirection;

/**
 * A driver whose one step copies a file into the image, and whose program prints its prompt and its login file and
 * relays one hook to the journal, so a test can see the step, the run, the mount and the relay reached where they
 * should.
 */
final readonly class TestDriver implements ContainerDriver
{
    use NamesItsDockerfile;
    use RunsInContainers;
    use ValidatesOfferedSettings;

    public const string KEY = 'test-driver';

    public const string FILE = '/etc/test-driver/greeting.txt';

    /**
     * Where the test driver reads its login.
     */
    public const string CREDENTIALS_FILE = '/home/agent/test-driver-login';

    public function key(): DriverKey
    {
        return DriverKey::fromString(self::KEY);
    }

    public function label(): string
    {
        return 'Test driver';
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
        return [new TestSignIn(), new TestBrowserSignIn()];
    }

    public function name(): string
    {
        return 'journal-agent-test-driver';
    }

    public function dockerfile(): string
    {
        return __DIR__.'/test-driver/Dockerfile';
    }

    public function command(AgentRun $run): array
    {
        return [
            'sh',
            '-c',
            'printf "%s" "$1"; cat "$2"; cat "$3"/*/SKILL.md 2>/dev/null; printf "{}" | journal-hook test-driver Stop',
            'test-driver',
            $run->prompt,
            $this->credentialsFile(),
            $this->skillsFolder(),
        ];
    }

    public function credentialsFile(): string
    {
        return self::CREDENTIALS_FILE;
    }

    public function skillsFolder(): string
    {
        return '/home/agent/test-driver-skills';
    }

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
        return ['test-model'];
    }

    public function efforts(): array
    {
        return ['low'];
    }

    public function defaultEffort(): string
    {
        return 'low';
    }
}
