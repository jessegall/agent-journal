<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Events\ProjectLinkUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectFilters;
use Domain\Projects\Tests\Support\SeedsLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LinkProjectFolderCommand::class)]
final class LinkProjectFolderTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_a_report_links_the_folder_and_gives_it_a_key(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->recordEvents();

        $this->sendReport($project, $code);

        $link = $this->linkOf($project);

        $this->assertSame(ProjectLinkStatus::Linked, $link->status);

        $this->assertSame(['laptop', '/Users/someone/journal'], [$link->machine->get(), $link->folder->get()]);

        $this->assertTrue($link->key()->isDefined());
        $this->assertRaised(ProjectLinkUpdated::class);
    }

    public function test_a_folder_linked_again_from_the_same_machine_joins_the_project_that_holds_it(): void
    {
        $actor = $this->actor();

        [$first, $firstCode] = $this->waitingProject($actor);
        [$second, $secondCode] = $this->waitingProject($actor);

        $this->sendReport($first, $firstCode);
        $this->sendReport($second, $secondCode);

        $projects = $this->domain(ProjectsApi::class);
        $secondKey = $this->linkOf($second)->key()->get();

        $this->assertSame($first->id, $second->refresh()->joined_project_id);
        $this->assertSame($first->id, $projects->findMany(ProjectFilters::holdingFolderOf($secondKey))->sole()->id);
        $this->assertSame([$first->id], Project::query()->listable()->pluck('id')->all());

        $filters = ProjectFilters::holdingFolderOf($secondKey)->withConnectionFor($secondKey)->withFolderLinks();
        $held = $projects->findMany($filters)->sole();

        $this->assertSame('/Users/someone/journal', $held->linkedFolder()->get());
        $this->assertSame($actor->actorId(), $held->keyUser());
        $this->assertTrue($held->isLinkedTo('/Users/someone/journal', $actor->actorId(), new Some('laptop.home')));
        $this->assertFalse($held->isLinkedTo('/Users/someone/journal', $this->actor()->actorId()));
    }

    public function test_another_folder_on_the_same_machine_keeps_its_own_project(): void
    {
        $actor = $this->actor();

        [$first, $firstCode] = $this->waitingProject($actor);
        [$second, $secondCode] = $this->waitingProject($actor);

        $this->sendReport($first, $firstCode);
        $this->sendReport($second, $secondCode, '/Users/someone/other');

        $this->assertNull($second->refresh()->joined_project_id);
    }

    public function test_a_second_report_with_the_same_code_is_refused(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->expectExceptionObject(ProjectRefused::linkCodeRefused());

        $this->sendReport($project, $code, '/Users/someone/other');
    }

    public function test_two_machines_keep_their_own_keys_and_folders_for_the_same_project(): void
    {
        [$project, $firstCode] = $this->waitingProject($this->actor());
        $this->sendReport($project, $firstCode);
        $firstKey = $this->linkOf($project)->key()->get();

        $this->dispatch(new CreateProjectLinkCommand($project->id));
        $secondCode = $project->links()->latest('id')->reorder('id', 'desc')->firstOrFail()->oneTimeCode()->get();
        $data = LinkProjectFolderData::new($secondCode, 'second-laptop', '/home/reader/copy');
        $secondKey = $this->dispatch(new LinkProjectFolderCommand($project->id, $data));

        $this->assertSame(2, $project->links()->count());
        $this->assertNotSame($firstKey, $secondKey);

        $projects = $this->domain(ProjectsApi::class);
        $first = ProjectFilters::holdingFolderOf($firstKey)->withConnectionFor($firstKey);
        $second = ProjectFilters::holdingFolderOf($secondKey)->withConnectionFor($secondKey);

        $this->assertSame('/Users/someone/journal', $projects->findMany($first)->sole()->linkedFolder()->get());
        $this->assertSame('/home/reader/copy', $projects->findMany($second)->sole()->linkedFolder()->get());
    }

    public function test_a_wrong_code_is_refused(): void
    {
        [$project] = $this->waitingProject($this->actor());

        $this->expectException(ProjectRefused::class);

        $this->sendReport($project, str_repeat('0', 64));
    }

    public function test_a_code_that_ran_out_is_refused(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->travel(11)->minutes();

        $this->expectException(ProjectRefused::class);

        $this->sendReport($project, $code);
    }
}
