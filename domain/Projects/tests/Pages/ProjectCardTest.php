<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Projects\Data\ProjectCardData;
use Domain\Projects\Http\ProjectCard;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;

#[Tests(ProjectCard::class)]
final class ProjectCardTest extends EngineTestCase
{
    public function test_a_project_shows_its_name_and_a_new_name_changes_it(): void
    {
        $this->actor();

        $project = $this->domain(ProjectsApi::class)->create(
            name: 'Journal',
            folder: new Some('/Users/someone/projects/agent-journal'),
        );

        $this->domain(ProjectsApi::class)->update($project->id, name: 'Notebook');

        $reference = RecordReference::to(Project::class, $project->id);
        $card = $this->domain(RecordCardRegistry::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(ProjectCardData::class, $card);
        $this->assertSame('Notebook', $card->title);
        $this->assertSame(route('projects.show', $project->id), $card->href);
    }
}
