<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Events\ProjectUpdated;
use Domain\Projects\ProjectsStore;
use Domain\Projects\Resources\ProjectResource;

#[Tests(UpdateProjectCommand::class)]
final class UpdateProjectTest extends EngineTestCase
{
    private const string SAMPLE_AGENT_JOURNAL_6 = 'Agent journal 6';

    public function test_the_segments_given_change(): void
    {
        $project = $this->project();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateProjectCommand($project->id, UpdateProjectData::from(['name' => self::SAMPLE_AGENT_JOURNAL_6])));

        $this->assertSame(self::SAMPLE_AGENT_JOURNAL_6, $updated->name);
        $this->assertRaised(ProjectUpdated::class);
    }

    private function project(): ProjectResource
    {
        $this->actor();

        return $this->domain(ProjectsStore::class)->create(CreateProjectData::from([
            'name' => 'Agent journal',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));
    }
}
