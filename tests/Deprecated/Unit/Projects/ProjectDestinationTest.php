<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Projects;

use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Projects\Exceptions\ProjectNotSelected;
use App\Deprecated\Projects\ProjectDestination;
use PhpOption\None;
use PhpOption\Some;
use PHPUnit\Framework\TestCase;

/**
 * A create goes to the project its sender chose, else the selected one: an agent's or a browser's on one project;
 * All projects without a choice is refused, and Global is a choice of its own.
 */
final class ProjectDestinationTest extends TestCase
{
    private const string PROJECT = 'project-a';

    private const string OTHER = 'project-b';

    public function test_one_selected_project_is_the_destination_when_nothing_was_selected(): void
    {
        $destination = $this->destination(ProjectSelection::of(self::PROJECT));

        $this->assertSame(self::PROJECT, $destination->projectFor(None::create()));
        $this->assertSame(self::PROJECT, $destination->selectedProject());
        $this->assertEquals(ProjectOwner::forProject(self::PROJECT), $destination->ownerFor(None::create()));
    }

    public function test_a_choice_names_the_destination_under_all_projects(): void
    {
        $destination = $this->destination(ProjectSelection::all());

        $this->assertSame(self::OTHER, $destination->projectFor(new Some(self::OTHER)));
        $this->assertEquals(ProjectOwner::global(), $destination->ownerFor(new Some(ProjectOwner::GLOBAL_KEY)));
    }

    public function test_all_projects_without_a_choice_is_refused(): void
    {
        $this->expectException(ProjectNotSelected::class);

        $this->destination(ProjectSelection::all())->projectFor(None::create());
    }

    public function test_the_selected_project_is_refused_under_all_projects(): void
    {
        $this->expectException(ProjectNotSelected::class);

        $this->destination(ProjectSelection::all())->selectedProject();
    }

    public function test_a_projectless_agent_defaults_to_global_for_a_record_that_can_be_global(): void
    {
        $destination = $this->destination(ProjectSelection::forUnassignedAgent('agent'));

        $this->assertEquals(ProjectOwner::global(), $destination->ownerFor(None::create()));
        $this->expectExceptionObject(ProjectNotSelected::forAgentWithoutProject());

        $destination->projectFor(new Some(self::PROJECT));
    }

    private function destination(ProjectSelection $selection): ProjectDestination
    {
        $projects = $this->createStub(CurrentProject::class);
        $projects->method('selection')->willReturn($selection);

        return new ProjectDestination($projects);
    }
}
