<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Events\ProjectLinkCreated;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;

#[CommandTest(CreateProjectLinkCommand::class)]
final class CreateProjectLinkTest extends EngineTestCase
{
    public function test_the_project_gets_a_link_waiting_on_a_one_time_code(): void
    {
        $actor = $this->actor();
        $project = $this->project($actor);

        $this->recordEvents();

        $this->dispatch(new CreateProjectLinkCommand($project->id));

        $this->assertTrue($this->codeOf($project)->isDefined());
        $this->assertRaised(ProjectLinkCreated::class);
    }

    public function test_making_the_link_again_replaces_its_code(): void
    {
        $actor = $this->actor();
        $project = $this->project($actor);

        $this->dispatch(new CreateProjectLinkCommand($project->id));

        $first = $this->codeOf($project)->get();

        $this->travel(2)->seconds();

        $this->dispatch(new CreateProjectLinkCommand($project->id));

        $this->assertNotSame($first, $this->codeOf($project)->get());
    }

    /**
     * A project of the actor.
     */
    private function project(Actor $actor): Project
    {
        $created = $this->asActor(
            $actor,
            fn () => $this->dispatch(
                new CreateProjectCommand(CreateProjectData::new(name: 'Journal', folder: '/projects/journal')),
            ),
        );

        return Project::query()->findOrFail($created->id);
    }

    /**
     * The code the project's link waits on.
     *
     * @param  Project  $project
     * @return Option<string>
     */
    private function codeOf(Project $project): Option
    {
        return $project->findLink()->flatMap(self::waitingCodeOf(...));
    }

    /**
     * The code the link waits on.
     *
     * @param  ProjectLink  $link
     * @return Option<string>
     */
    private static function waitingCodeOf(ProjectLink $link): Option
    {
        return $link->oneTimeCode();
    }
}
