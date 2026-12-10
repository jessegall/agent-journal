<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker\Fixtures;

use App\Engine\Docker\Concerns\NamesItsDockerfile;
use App\Deprecated\Drivers\Concerns\RunsInContainers;
use App\Deprecated\Drivers\Concerns\ValidatesOfferedSettings;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Drivers\Dtos\DriverContext;
use App\Deprecated\Drivers\Dtos\DriverFrame;
use App\Deprecated\Drivers\Dtos\DriverInput;
use App\Deprecated\Drivers\Enums\MarkTone;
use App\Deprecated\Drivers\Enums\SignInCodeDirection;
use Tests\Deprecated\Docker\Fixtures\TestSignIn;
use Tests\Deprecated\Docker\Fixtures\TestBrowserSignIn;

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

    /**
     * The provider: it answers the open line as ready, and each prompt line with the login and the skills it holds.
     */
    private const string PROVIDER = <<<'SH'
        while IFS= read -r line; do
            case "$line" in
                *'"open"'*) printf '{"type":"ready","text":"test-driver"}\n' ;;
                *'"prompt"'*) printf '{"type":"completed","text":"%s%s"}\n' "$(cat "$1")" "$(cat "$2"/*/SKILL.md 2>/dev/null)" ;;
            esac
        done
        SH;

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

    public function accountProvider(): string
    {
        return 'Test';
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

    public function protocolCommand(DriverContext $context): array
    {
        return ['sh', '-c', self::PROVIDER, self::KEY, $this->credentialsFile(), $this->skillsFolder()];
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
}
