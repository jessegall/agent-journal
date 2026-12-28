<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Attributes\DataResolver;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Events\StorageLockEvent;
use Domain\Projects\Http\Support\WorkingAgentReader;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WorkingAgentReader::class)]
final class WorkingAgentReaderTest extends EngineTestCase
{
    use SeedsDockerWriters;

    public function test_the_page_of_a_project_follows_the_turns_of_the_agents_that_work_in_it_alone(): void
    {
        $this->actor();

        $worker = $this->dockerWriter();
        $project = Project::query()->sole();

        $this->agentActor();

        $followed = $this->app->make(WorkingAgentReader::class)->reloadEvents($project);

        $place = RecordReference::to(Project::class, $project->id);

        $this->assertSame([
            ...DataResolver::broadcastNamesAt([ProjectEvent::class, StorageLockEvent::class], [$place]),
            DataResolver::broadcastNameAt(DriverRunShownEvent::class, RecordReference::toActor($worker->actorId())),
        ], $followed);
    }
}
