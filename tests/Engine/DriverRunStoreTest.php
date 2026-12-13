<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Presence\Commands\UpdateStaleActorPresences\UpdateStaleActorPresencesCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use PhpOption\None;

#[EngineTest(DriverRunStore::class)]
final class DriverRunStoreTest extends EngineTestCase
{
    public function test_a_turn_works_for_its_subject_from_its_start_to_its_end(): void
    {
        $runId = $this->startRun('inbox:chat', 'token');

        $working = $this->runs()->workingRunOf('inbox:chat');
        $subjects = $this->runs()->workingSubjectsOf(['inbox:chat', 'inbox:other']);

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertSame($runId, $working->get()->id);
        $this->assertSame(['inbox:chat'], $subjects);
        $this->assertTrue($this->runs()->workingRunOf('inbox:chat')->isEmpty());
    }

    public function test_a_run_left_open_works_no_longer_once_a_newer_run_ended(): void
    {
        $this->startRun('inbox:chat', 'lost');

        $runId = $this->startRun('inbox:chat', 'token');

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertTrue($this->runs()->workingRunOf('inbox:chat')->isEmpty());
    }

    public function test_a_run_left_open_works_no_longer_once_its_agent_is_offline(): void
    {
        $this->startRun('inbox:chat', 'lost');

        $this->travel(16)->minutes();
        $this->dispatch(new UpdateStaleActorPresencesCommand(15));

        $this->assertTrue($this->runs()->workingRunOf('inbox:chat')->isEmpty());
    }

    public function test_a_started_run_raises_its_start(): void
    {
        $this->recordEvents();

        $this->startRun('inbox:chat', 'token');

        $this->assertRaised(DriverRunStarted::class);
    }

    private function startRun(string $subject, string $token): string
    {
        $actorId = $this->actor()->getKey();

        return $this->dispatch(new CreateDriverRunCommand($actorId, $subject, DriverRun::hashOf($token), StreamJsonDriver::class, None::create()))->id;
    }

    private function runs(): DriverRunStore
    {
        return $this->app->make(DriverRunStore::class);
    }
}
