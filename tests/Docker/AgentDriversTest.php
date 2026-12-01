<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Drivers\AgentContainerService;
use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Codex\CodexDriver;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Values\AgentRun;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Each real driver answers a message in its container with the model and effort it was given. A driver whose
 * account credential is not in the test's environment is skipped.
 */
#[TimeLimit(seconds: 900, reason: 'A first start builds the driver image, and each driver answers over the network.')]
final class AgentDriversTest extends DockerTestCase
{
    private const string PROMPT = 'Answer with one short greeting.';

    /**
     * @return array<string, array{AgentDriver, string, string}>
     */
    public static function drivers(): array
    {
        return [
            'claude' => [new ClaudeDriver(), 'haiku', 'JOURNAL_TEST_CLAUDE_CREDENTIAL'],
            'codex' => [new CodexDriver(), 'gpt-6-luna', 'JOURNAL_TEST_CODEX_CREDENTIAL'],
        ];
    }

    #[Test]
    #[DataProvider('drivers')]
    public function the_driver_answers_a_message(AgentDriver $driver, string $model, string $credentialVariable): void
    {
        $credential = (string) getenv($credentialVariable);

        if ($credential === '') {
            $this->markTestSkipped("{$credentialVariable} is not set.");
        }

        $container = $this->app->make(AgentContainerService::class)->start(
            $driver,
            new AgentRun($model, 'low', self::PROMPT, $credential),
            'journal-docker-test-'.Str::lower(Str::random(8)),
            'no-session',
        );
        $this->started($container);

        $this->assertSame(0, $this->exitCodeOf($container));
        $this->assertNotSame('', trim($this->logsOf($container)));
    }
}
