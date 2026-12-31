<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\ProjectReadRefusal;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ListedPlaces;
use Domain\Projects\Support\ProjectFileReader;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectFileReader::class)]
final class ProjectFileReaderTest extends EngineTestCase
{
    use PreparesCheckouts;
    use SeedsLinks;
    use SeedsStorage;

    public function test_a_project_in_docker_is_read_there(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Http::fake(['http://files/*' => Http::response('{"refused":"private"}')]);

        $this->assertSame(ProjectReadRefusal::PrivateFile, $this->refusalOf($project->id));
    }

    public function test_a_project_without_files_or_that_is_gone_says_there_are_none(): void
    {
        $this->actor();

        $this->assertSame(ProjectReadRefusal::WithoutFiles, $this->refusalOf($this->projectIn('')->id));
        $this->assertSame(ProjectReadRefusal::WithoutFiles, $this->refusalOf(Str::lower((string) Str::ulid())));
    }

    public function test_after_a_new_link_the_folder_is_asked_under_another_key(): void
    {
        [$project, $code] = $this->waitingProjectWithoutFolder($this->actor());

        $this->sendReport($project, $code, '/work/wrong');

        $first = $project->fresh()->confirmedFolder()->get();

        $this->travel(5)->minutes();
        $this->dispatch(new CreateProjectLinkCommand($project->id));
        $this->sendReport($project, $project->fresh()->linkCode()->get(), '/work/right');

        $second = $project->fresh()->confirmedFolder()->get();

        $this->assertSame(['/work/wrong', '/work/right'], [$first->path->get(), $second->path->get()]);
        $this->assertNotSame($first->linkKey, $second->linkKey);
    }

    #[WritesRecords('a copy whose files are ready, without the containers that make one')]
    public function test_a_copy_is_read_where_its_agent_works_and_only_there(): void
    {
        $viewer = $this->actor();
        $project = $this->readyProject();

        Queue::fake();
        Http::fake(['http://files/*' => Http::response('{"refused":"private"}')]);

        $this->assertTrue($this->reader()->copyOf($project->id, $viewer->actorId())->isEmpty());

        $checkout = $this->createCheckoutFor($project, FolderMode::Worktree);
        $copy = $this->reader()->copyOf($project->id, $viewer->actorId())->get();

        $this->assertNotSame($project->id, $copy->key());
        $this->assertSame(ProjectReadRefusal::Preparing, $this->refusalIn($copy));

        ProjectCheckout::query()->whereKey($checkout->id)->update(['status' => ProjectCheckoutStatus::Ready]);

        $this->assertSame(ProjectReadRefusal::PrivateFile, $this->refusalIn($copy));

        ProjectCheckout::query()->whereKey($checkout->id)->update(['status' => ProjectCheckoutStatus::Ended]);

        $this->assertSame(ProjectReadRefusal::CopyGone, $this->refusalIn($copy));
    }

    public function test_a_search_notes_where_a_list_is_and_an_older_reader_is_not_able(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $place = FilesPlace::ofProject($project->id);
        $search = ProjectQuestion::names('handle-1', 'a');

        Http::fake(['http://files/*' => Http::response('{"refused":"malformed"}')]);

        $this->assertSame(ProjectReadRefusal::Malformed, $this->refusalIn($place));
        $this->assertFalse($this->app->make(ListedPlaces::class)->hasAny());
        $this->assertSame(ProjectReadRefusal::NotAble, $this->reader()->read($place, $search)->refusal->get());
        $this->assertTrue($this->app->make(ListedPlaces::class)->has($place));
    }

    private function refusalOf(string $projectId): ProjectReadRefusal
    {
        return $this->refusalIn(FilesPlace::ofProject($projectId));
    }

    private function refusalIn(FilesPlace $place): ProjectReadRefusal
    {
        return $this->reader()->read($place, ProjectQuestion::file('.env'))->refusal->get();
    }

    private function reader(): ProjectFileReader
    {
        return $this->app->make(ProjectFileReader::class);
    }
}
