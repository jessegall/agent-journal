<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Sessions\Commands\RemoveStoppingDrivers\RemoveStoppingDriversCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use Tests\Deprecated\Support\Docker\AgentContainerRecording;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A driver told to stop completes its stop once Docker confirms its container gone; while Docker cannot be reached the
 * stop stays on record and is tried again once its wait has passed.
 */
#[TestsCommand(RemoveStoppingDriversCommand::class)]
final class RemoveStoppingDriversTest extends TestCase
{
    private const string GENERATION = '00000000-0000-4000-8000-000000000003';

    use RefreshHookDatabase;

    public function test_a_stop_completes_once_docker_confirms_the_container_gone(): void
    {
        new AgentContainerRecording()->install();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new StopSessionDriverCommand($session->id, self::GENERATION));

        $this->journal->asSystem(new RemoveStoppingDriversCommand());

        $this->assertSame(DriverLifecycle::Stopped, $session->driver()->firstOrFail()->lifecycle);
    }

    public function test_a_removal_docker_cannot_make_waits_and_is_tried_again(): void
    {
        $docker = new AgentContainerRecording();
        $docker->install();
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new StopSessionDriverCommand($session->id, self::GENERATION));

        $docker->isReachable = false;
        $this->journal->asSystem(new RemoveStoppingDriversCommand());
        $deferred = $session->driver()->firstOrFail();
        $docker->isReachable = true;
        $this->journal->asSystem(new RemoveStoppingDriversCommand());
        $isStillStopping = $session->driver()->firstOrFail()->lifecycle === DriverLifecycle::Stopping;
        $this->travelTo($deferred->removal_due_at);
        $this->journal->asSystem(new RemoveStoppingDriversCommand());

        $whileDeferred = [$deferred->lifecycle, $deferred->removal_attempts, $isStillStopping];
        $this->assertSame([DriverLifecycle::Stopping, 1, true], $whileDeferred);
        $this->assertSame(DriverLifecycle::Stopped, $session->driver()->firstOrFail()->lifecycle);
    }
}
