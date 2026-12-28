<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Engine\Domains\QueryLimit;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Attributes\DataResolver;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Events\StorageLockEvent;
use Domain\Projects\Http\Support\WorkingAgentReader;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\ProjectFilters;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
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

    public function test_a_project_with_more_open_checkouts_than_one_query_gives_still_shows_everyone_in_it(): void
    {
        $this->actor();
        $this->dockerWriter();

        $project = Project::query()->sole();

        $this->fillWithReaders($project->checkouts()->sole(), QueryLimit::MOST_RECORDS);

        $everyone = QueryLimit::MOST_RECORDS + 1;
        $filters = ProjectFilters::all()->only($project->id)->withOpenCheckouts();
        $found = $this->domain(ProjectsApi::class)->findFirst($filters)->get();

        $this->assertCount($everyone, $this->app->make(WorkingAgentReader::class)->agentsOf($project));
        $this->assertCount($everyone, $found->openCheckouts());
    }

    /**
     * Has so many other agents read the folder of the checkout.
     */
    #[WritesRecords('more checkouts than a command makes in the time of a test')]
    private function fillWithReaders(ProjectCheckout $checkout, int $count): void
    {
        $actors = array_map(static fn (): array => [
            'id' => strtolower((string) Str::ulid()),
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count));

        $readers = array_map(static fn (array $actor): array => [
            ...$checkout->getAttributes(),
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => $actor['id'],
            'role' => CheckoutRole::Reader->value,
        ], $actors);

        DB::table('actors')->insert($actors);
        DB::table('project_checkouts')->insert($readers);
    }
}
