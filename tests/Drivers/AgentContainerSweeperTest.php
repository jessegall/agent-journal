<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentContainerSweeper;
use App\Drivers\Jobs\SweepAgentContainers;
use App\Engine\Drivers\AgentContainer;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\Support\Attributes\TestSubject;

/**
 * The round of the journal along the containers of agents, which end by themselves what no command uses.
 */
#[TestSubject(AgentContainerSweeper::class)]
final class AgentContainerSweeperTest extends AgentContainerTestCase
{
    public function test_every_container_of_an_agent_that_runs_gets_a_sweep(): void
    {
        $this->app->make(AgentContainerSweeper::class)();
        $this->assertSame([], $this->docker->execs);

        $name = new AgentContainer($this->workingAgent())->name();

        $this->app->call([new SweepAgentContainers(), 'handle']);

        $this->assertSame(
            ['sh', '/usr/local/bin/journal-container-sweep', '/run/journal-driver/processes', $name],
            $this->lastExec()->command,
        );

        $this->docker->endContainer($name);
        $execs = count($this->docker->execs);

        $this->app->make(AgentContainerSweeper::class)();
        $this->assertCount($execs, $this->docker->execs);
    }

    public function test_what_a_sweep_ended_stands_in_the_system_log_once(): void
    {
        $actorId = $this->workingAgent();
        $folder = new AgentContainer($actorId)->processesFolderIn(config()->string('journal.accounts.driver_stdio_root'));
        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/swept", "agent-one|107:php router.php\nno line of the sweep\n");

        $this->app->make(AgentContainerSweeper::class)();
        $this->app->make(AgentContainerSweeper::class)();

        $log->shouldHaveReceived('warning')->once()->with(Mockery::type('string'), [
            'command' => 'php router.php',
            'container' => 'agent-one',
            'minutes' => 107,
            'actor' => $actorId,
        ]);
    }

    public function test_the_scheduler_starts_a_round_every_five_minutes(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->sole(static fn (Event $event): bool => $event->description === 'sweep-agent-containers');

        $this->assertSame('*/5 * * * *', $event->expression);
    }
}
