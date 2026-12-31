<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Queue\Enums\WorkerLine;
use Domain\Projects\Jobs\StartProjectDocker;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\KeptTurns;

#[TestSubject(StartProjectDocker::class)]
final class StartProjectDockerTest extends EngineTestCase
{
    use SeedsDockerWriters;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        config(['projects.docker_root' => storage_path('framework/testing/project-docker')]);
    }

    public function test_the_docker_starts_while_the_turn_that_waits_for_it_holds_the_only_place_for_turns(): void
    {
        $agent = $this->dockerWriter();
        $docker = $this->startAgent($agent);
        $container = $docker->inspectNamed($this->startedNamed($docker, 'journal-agent-')->name)->get()->id;

        // The one place is taken by the agent's own turn: whatever goes on the line of the turns waits.
        $turns = KeptTurns::install($this->app);

        $jobs = $this->app->make(Dispatcher::class);

        $jobs->dispatch(new StartProjectDocker($agent->actorId(), $container));

        $this->assertCount(1, $this->startsNamed($docker, 'journal-project-docker-'));
        $this->assertSame([], $turns->jobs());
    }

    public function test_it_goes_ahead_of_the_copies_on_their_workers(): void
    {
        $job = new StartProjectDocker('actor', 'container');

        $this->assertSame([WorkerLine::Copies->value, WorkerLine::AWAITED_QUEUE], [$job->connection, $job->queue]);
        $this->assertSame(WorkerLine::AWAITED_QUEUE, WorkerLine::Copies->queues()[0]);
    }
}
