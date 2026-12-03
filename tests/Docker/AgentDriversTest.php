<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Drivers\AgentContainerService;
use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Codex\CodexDriver;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Dtos\AgentRun;
use Illuminate\Support\Str;
use PhpOption\None;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Each real driver answers a message in its container with the model and effort it was given, logged in as its test
 * account, and answers a second one that continues the conversation in the agent's home volume. A driver whose test
 * account holds no login file is skipped.
 */
#[TimeLimit(seconds: 900, reason: 'A first start builds the driver image, and each driver answers over the network.')]
final class AgentDriversTest extends DockerTestCase
{
    /**
     * The word the first run is told to keep, and the second run must name from the conversation it continues.
     */
    private const string KEPT_WORD = 'ORCHID';

    private const string FIRST_PROMPT = 'Remember the word '.self::KEPT_WORD.' and answer with one short greeting.';

    private const string SECOND_PROMPT = 'Which word did I ask you to remember? Answer with that word only.';

    /**
     * @return array<string, array{class-string<AgentDriver>, string, string}>
     */
    public static function drivers(): array
    {
        return [
            'claude' => [ClaudeDriver::class, 'haiku', 'test-claude'],
            'codex' => [CodexDriver::class, 'gpt-6-luna', 'test-codex'],
        ];
    }

    #[Test]
    #[DataProvider('drivers')]
    /**
     * @param  class-string<AgentDriver>  $driverClass
     */
    public function the_driver_replies_a_message(string $driverClass, string $model, string $account): void
    {
        $driver = $this->app->make($driverClass);
        $login = config('journal.accounts.root')."/{$account}/".basename($driver->credentialsFile());

        if (! is_file($login)) {
            $this->markTestSkipped("The test account {$account} holds no login file.");
        }

        $agent = $this->newAgentId();
        $session = $this->newSessionId();

        $this->runOnce($driver, new AgentRun($model, 'low', self::FIRST_PROMPT, $account, $agent, false, $session));
        $reply = $this->runOnce(
            $driver,
            new AgentRun($model, 'low', self::SECOND_PROMPT, $account, $agent, true, $session),
        );

        $this->assertStringContainsStringIgnoringCase(self::KEPT_WORD, $reply);
    }

    /**
     * Runs the driver once to its end and returns what it printed.
     */
    private function runOnce(AgentDriver $driver, AgentRun $run): string
    {
        $container = $this->app->make(AgentContainerService::class)->start(
            $driver,
            $run,
            'turn-'.Str::lower(Str::random(8)),
            'journal-docker-test-'.Str::lower(Str::random(8)),
            'no-session',
            None::create(),
        );
        $this->started($container);

        $this->assertSame(0, $this->exitCodeOf($container));

        return $this->logsOf($container);
    }
}
