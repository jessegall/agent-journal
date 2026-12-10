<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Deprecated\Drivers\Claude\ClaudeDriver;
use App\Deprecated\Drivers\Codex\CodexDriver;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\Dtos\AgentRun;
use App\Deprecated\Drivers\Dtos\DriverContext;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\Docker\DockerTestCase;

/**
 * Each real driver takes a turn in a generation of its container with the model and effort it was given, logged in as
 * its test account, and a second generation resumes the provider's session; Claude, whose turn ends with its reply,
 * answers from that conversation. A driver whose test account holds no login file is skipped.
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
    public function a_new_generation_resumes_the_providers_session_and_takes_a_turn(
        string $driverClass,
        string $model,
        string $account,
    ): void {
        $driver = $this->signedInDriver($driverClass, $account);
        $run = new AgentRun($account, $this->newAgentId(), $this->newSessionId());
        $first = new DriverContext($run->session, 'generation-1', (string) Str::uuid(), false, $model, 'low');

        $providerSession = $this->turnInGeneration($driver, $run, $first, self::FIRST_PROMPT)[0];
        $resumed = new DriverContext($run->session, 'generation-2', $providerSession, true, $model, 'low');
        $resumedSession = $this->turnInGeneration($driver, $run, $resumed, self::SECOND_PROMPT)[0];

        $this->assertSame($providerSession, $resumedSession);
    }

    #[Test]
    public function claude_recalls_the_conversation_its_new_generation_resumed(): void
    {
        $driver = $this->signedInDriver(ClaudeDriver::class, 'test-claude');
        $run = new AgentRun('test-claude', $this->newAgentId(), $this->newSessionId());
        $first = new DriverContext($run->session, 'generation-1', (string) Str::uuid(), false, 'haiku', 'low');

        $providerSession = $this->turnInGeneration($driver, $run, $first, self::FIRST_PROMPT)[0];
        $resumed = new DriverContext($run->session, 'generation-2', $providerSession, true, 'haiku', 'low');
        $reply = $this->turnInGeneration($driver, $run, $resumed, self::SECOND_PROMPT)[1];

        $this->assertStringContainsStringIgnoringCase(self::KEPT_WORD, $reply);
    }

    /**
     * The driver of the class, when its test account holds a login file; the test is skipped otherwise.
     *
     * @param  class-string<ContainerDriver>  $driverClass
     */
    private function signedInDriver(string $driverClass, string $account): ContainerDriver
    {
        $driver = $this->app->make($driverClass);
        $login = config('journal.accounts.root')."/{$account}/".basename($driver->credentialsFile());

        if (! is_file($login)) {
            $this->markTestSkipped("The test account {$account} holds no login file.");
        }

        return $driver;
    }

    /**
     * Starts a generation, opens the provider's session and runs one turn in it; gives the session id its ready frame
     * named and the text its turn completed with.
     *
     * @return array{string, string}
     */
    private function turnInGeneration(
        ContainerDriver $driver,
        AgentRun $run,
        DriverContext $context,
        string $prompt,
    ): array {
        $this->startedGeneration($driver, $run, $context);
        [$stdio, $providerSession] = $this->opened($driver, $run, $context);
        $opened = $context->resumingAs($providerSession);
        $reply = $this->replyOf($driver, $stdio, $opened, $prompt);
        $stdio->close();

        return [$providerSession, $reply];
    }
}
