<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Engine\Domains\QueryLimit;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Attributes\DataResolver;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Events\StorageLockEvent;
use Domain\Projects\Http\Support\WorkingAgentReader;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectFilters;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Domain\Projects\Tests\Support\SeedsManyReaders;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WorkingAgentReader::class)]
final class WorkingAgentReaderTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsDockerWriters;
    use SeedsManyReaders;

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

    public function test_an_agent_whose_work_is_over_no_longer_works_in_the_project(): void
    {
        $this->actor();

        $this->dockerWriter();

        $project = Project::query()->sole();

        // Messages to the child would otherwise start its turns.
        Queue::fake();

        [, $child, $inboxId] = $this->assignedFamily();
        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);

        $this->asActor($child, fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data)));

        $this->assertCount(2, $this->app->make(WorkingAgentReader::class)->agentsOf($project));

        $this->asActor($child, fn (): string => $this->write($inboxId, 'The work is done.'));

        $this->app->forgetScopedInstances();

        $this->assertCount(1, $this->app->make(WorkingAgentReader::class)->agentsOf($project));
    }

    public function test_a_project_with_more_open_checkouts_than_one_query_gives_still_shows_everyone_in_it(): void
    {
        $this->actor();

        $this->dockerWriter();

        $project = Project::query()->sole();

        $this->fillWithReaders($project->checkouts()->sole(), QueryLimit::RECORD_LIMIT);

        $everyone = QueryLimit::RECORD_LIMIT + 1;
        $filters = ProjectFilters::all()->only($project->id)->withOpenCheckouts();
        $found = $this->domain(ProjectsApi::class)->findFirst($filters)->get();

        $this->assertCount($everyone, $this->app->make(WorkingAgentReader::class)->agentsOf($project));
        $this->assertCount($everyone, $found->openCheckouts());
    }
}
