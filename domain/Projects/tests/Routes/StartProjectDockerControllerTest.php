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
use Domain\Projects\Support\DockerStartNotes;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartProjectDockerController::class)]
final class StartProjectDockerControllerTest extends EngineTestCase
{
    use SeedsDockerWriters;

    private const string TOKEN = 'token-of-the-run';

    private const string CONTAINER = 'a1b2c3d4e5f6';

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['projects.docker_root' => storage_path('framework/testing/project-docker')]);
    }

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

    public function test_the_words_say_why_the_docker_is_not_there_as_far_as_the_journal_knows(): void
    {
        $this->actor();

        $agent = $this->dockerWriter();
        $projectId = $this->checkoutOf($agent)->project_id;
        $tokenHash = DriverRun::hashOf(self::TOKEN);

        $this->dispatch(
            new CreateDriverRunCommand($agent->actorId(), 'inbox:one', $tokenHash, StreamJsonDriver::class),
        );

        Queue::fake();

        $ask = fn (): string => $this->withToken(self::TOKEN)
            ->post(route('projects.docker'), ['container' => self::CONTAINER])
            ->json('message');

        $unknown = $ask();
        $waiting = $ask();

        $this->app->make(DockerStartNotes::class)->failed($projectId, 'no space left on device');

        $failed = $ask();

        $this->assertStringContainsString(__('projects.prompts.docker_start_unanswered'), $unknown);
        $this->assertStringContainsString(__('projects.docker.start_waiting'), $waiting);
        $this->assertStringContainsString('no space left on device', $failed);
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
