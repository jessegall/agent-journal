<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\PrintDriver;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\SessionSettings;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use PhpOption\None;
use PhpOption\Option;
use RuntimeException;

#[EngineTest(SessionRunner::class)]
final class SessionRunnerTest extends EngineTestCase
{
    public function test_a_turn_whose_program_fails_to_start_ends_its_run(): void
    {
        $failure = new RuntimeException('The program did not start.');
        $this->app->instance(ProgramLauncher::class, $this->launcherFailingWith($failure));
        $settings = new SessionSettings(PrintDriver::class, $this->accountId(), Model::Haiku, Effort::Low, '/work', 'inbox:chat');
        $actor = $this->actor();
        $caught = null;
        $this->recordEvents();

        try {
            $this->app->make(SessionRunner::class)->request($actor, $settings, 'Hello');
        } catch (RuntimeException $thrown) {
            $caught = $thrown;
        }

        $this->assertSame($failure, $caught);
        $this->assertRaised(DriverRunEnded::class);
    }

    private function launcherFailingWith(RuntimeException $failure): ProgramLauncher
    {
        return new readonly class($failure) implements ProgramLauncher
        {
            public function __construct(private RuntimeException $failure) {}

            public function start(ProgramStartOptions $start): ProgramConnection
            {
                throw $this->failure;
            }

            public function startTerminal(ProgramStartOptions $start): TerminalConnection
            {
                throw $this->failure;
            }

            public function agentContainerStartedAt(string $actorId): Option
            {
                return None::create();
            }

            public function stopAgentContainer(string $actorId): void {}
        };
    }
}
