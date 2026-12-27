<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\ProjectCardData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Http\ProjectCard;
use Domain\Projects\Models\Project;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectCard::class)]
final class ProjectCardTest extends EngineTestCase
{
    public function test_a_project_shows_its_name_and_a_new_name_changes_it(): void
    {
        $this->actor();

        $project = $this->dispatch(
            new CreateProjectCommand(
                CreateProjectData::new(name: 'Journal', folder: '/Users/someone/projects/agent-journal'),
            ),
        );

        $this->dispatch(new UpdateProjectCommand($project->id, UpdateProjectData::new('Notebook')));

        $reference = RecordReference::to(Project::class, $project->id);
        $card = $this->domain(RecordCardRegistry::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(ProjectCardData::class, $card);
        $this->assertSame('Notebook', $card->title);
        $this->assertSame(route('projects.show', $project->id), $card->href);
    }
}
