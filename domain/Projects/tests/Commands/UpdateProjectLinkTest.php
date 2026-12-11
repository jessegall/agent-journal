<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Events\ProjectLinkUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\ProjectsStore;

#[Tests(UpdateProjectLinkCommand::class)]
final class UpdateProjectLinkTest extends EngineTestCase
{
    public function test_the_right_code_links_the_folder_and_spends_the_code(): void
    {
        $actor = $this->actor();
        [$project, $code] = $this->waitingProject($actor);
        $this->recordEvents();
        $data = new UpdateProjectLinkData($code, '/Users/someone/journal', 'git@example.com:someone/journal.git');

        $this->dispatch(new UpdateProjectLinkCommand($actor->getKey(), $project->id, $data));

        $link = $this->linkOf($project);
        $this->assertSame('/Users/someone/journal', $link->folder->get());
        $this->assertSame('git@example.com:someone/journal.git', $link->remote->get());
        $this->assertTrue($link->key()->isDefined());
        $this->assertTrue($link->oneTimeCode()->isEmpty());
        $found = $this->domain(ProjectsStore::class)->findByLinkKey($link->key()->get());
        $this->assertSame($project->id, $found->get()->id);
        $this->assertRaised(ProjectLinkUpdated::class);
    }

    public function test_a_wrong_code_is_refused(): void
    {
        $actor = $this->actor();
        [$project] = $this->waitingProject($actor);

        $this->expectException(ProjectRefused::class);

        $data = new UpdateProjectLinkData(str_repeat('0', 64), '/Users/someone/journal');
        $this->dispatch(new UpdateProjectLinkCommand($actor->getKey(), $project->id, $data));
    }

    public function test_a_code_that_ran_out_is_refused(): void
    {
        $actor = $this->actor();
        [$project, $code] = $this->waitingProject($actor);
        $this->travel(11)->minutes();

        $this->expectException(ProjectRefused::class);

        $data = new UpdateProjectLinkData($code, '/Users/someone/journal');
        $this->dispatch(new UpdateProjectLinkCommand($actor->getKey(), $project->id, $data));
    }

    /**
     * A project of the actor whose link waits, with the code it waits on.
     *
     * @return array{0: Project, 1: string}
     */
    private function waitingProject(Actor $actor): array
    {
        $projects = $this->domain(ProjectsStore::class);
        $created = $projects->create($actor, new CreateProjectData('Journal', '/projects/journal'));
        $projects->createLink($actor, $created->id);
        $project = Project::query()->findOrFail($created->id);

        return [$project, $this->linkOf($project)->oneTimeCode()->get()];
    }

    /**
     * The project's link.
     */
    private function linkOf(Project $project): ProjectLink
    {
        return $this->domain(ProjectsStore::class)->linkOf($project)->get();
    }
}
