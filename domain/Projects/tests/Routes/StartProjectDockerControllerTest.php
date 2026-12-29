<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Http\Controllers\StartProjectDockerController;
use Domain\Projects\Jobs\MeasureDockerDisk;
use Domain\Projects\Jobs\StartProjectDocker;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartProjectDockerController::class)]
final class StartProjectDockerControllerTest extends EngineTestCase
{
    private const string TOKEN = 'token-of-the-run';

    private const string CONTAINER = 'a1b2c3d4e5f6';

    public function test_a_container_has_the_docker_started_for_the_agent_of_its_run_also_once_that_ended(): void
    {
        $agent = $this->newActor();
        $tokenHash = DriverRun::hashOf(self::TOKEN);

        $run = $this->dispatch(
            new CreateDriverRunCommand($agent->actorId(), 'inbox:one', $tokenHash, StreamJsonDriver::class),
        );

        Queue::fake();

        $this->withToken(self::TOKEN)
            ->post(route('projects.docker'), ['container' => self::CONTAINER])
            ->assertAccepted()
            ->assertJsonStructure(['message']);

        Queue::assertPushed(MeasureDockerDisk::class);

        $job = Queue::pushed(StartProjectDocker::class)->sole();

        $this->assertSame([$agent->actorId(), self::CONTAINER], [$job->actorId, $job->container]);

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->withToken(self::TOKEN)
            ->post(route('projects.docker'), ['container' => self::CONTAINER])
            ->assertAccepted();
    }

    public function test_nobody_without_a_run_starts_a_docker_and_a_container_is_named_by_its_id(): void
    {
        Queue::fake();

        $this->withExceptionHandling();

        $this->withToken('unknown')
            ->post(route('projects.docker'), ['container' => self::CONTAINER])
            ->assertUnauthorized();

        $tokenHash = DriverRun::hashOf(self::TOKEN);

        $this->dispatch(
            new CreateDriverRunCommand($this->newActor()->actorId(), 'inbox:one', $tokenHash, StreamJsonDriver::class),
        );

        $this->withToken(self::TOKEN)
            ->postJson(route('projects.docker'), ['container' => '../images'])
            ->assertUnprocessable();

        Queue::assertNotPushed(StartProjectDocker::class);
    }
}
