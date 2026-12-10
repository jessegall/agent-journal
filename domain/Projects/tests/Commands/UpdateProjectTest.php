<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Events\ProjectUpdated;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Resources\ProjectResource;

#[Tests(UpdateProjectCommand::class)]
final class UpdateProjectTest extends EngineTestCase
{
    public function test_the_parts_given_change(): void
    {
        $project = $this->project();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateProjectCommand($this->actor()->getKey(), $project->id, new UpdateProjectData(name: 'Agent journal 6')));

        $this->assertSame('Agent journal 6', $updated->name);
        $this->assertRaised(ProjectUpdated::class);
    }

    private function project(): ProjectResource
    {
        return $this->domain(ProjectsDomain::class)->create($this->actor(), new CreateProjectData('Agent journal', '/Users/someone/projects/agent-journal'));
    }
}
