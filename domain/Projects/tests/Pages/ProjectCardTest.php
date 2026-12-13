<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\RecordCards\RecordCardReader;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\ProjectCardData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Http\ProjectCard;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;

#[Tests(ProjectCard::class)]
final class ProjectCardTest extends EngineTestCase
{
    public function test_a_project_shows_its_name_and_a_new_name_changes_it(): void
    {
        $this->actor();

        $project = $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));

        $this->domain(ProjectsApi::class)->update($project->id, UpdateProjectData::from(['name' => 'Notebook']));

        $reference = RecordReference::to(Project::class, $project->id);
        $card = $this->domain(RecordCardReader::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(ProjectCardData::class, $card);
        $this->assertSame('Notebook', $card->title);
        $this->assertSame(route('projects.show', $project->id), $card->href);
    }
}
