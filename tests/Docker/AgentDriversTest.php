<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Codex\CodexDriver;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Dtos\DriverContext;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Each real driver answers a message in a generation of its container with the model and effort it was given, logged
 * in as its test account, and a second generation that resumes the provider's session answers from that conversation.
 * A driver whose test account holds no login file is skipped.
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
     * @return array<string, array{class-string<ContainerDriver>, string, string}>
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
     * @param  class-string<ContainerDriver>  $driverClass
     */
    public function the_driver_replies_a_message(string $driverClass, string $model, string $account): void
    {
        $driver = $this->app->make($driverClass);
        $login = config('journal.accounts.root')."/{$account}/".basename($driver->credentialsFile());

        if (! is_file($login)) {
            $this->markTestSkipped("The test account {$account} holds no login file.");
        }

        $run = new AgentRun($account, $this->newAgentId(), $this->newSessionId());
        $first = new DriverContext($run->session, 'generation-1', (string) Str::uuid(), false, $model, 'low');

        $this->startedGeneration($driver, $run, $first);
        [$stdio, $providerSession] = $this->opened($driver, $run, $first);
        $this->replyOf($driver, $stdio, $first, self::FIRST_PROMPT);
        $stdio->close();
        $resumed = new DriverContext($run->session, 'generation-2', $providerSession, true, $model, 'low');
        $this->startedGeneration($driver, $run, $resumed);
        [$again] = $this->opened($driver, $run, $resumed);
        $reply = $this->replyOf($driver, $again, $resumed, self::SECOND_PROMPT);

        $this->assertStringContainsStringIgnoringCase(self::KEPT_WORD, $reply);
    }
}
