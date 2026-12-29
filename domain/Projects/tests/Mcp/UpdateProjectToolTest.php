<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Mcp\Tools\UpdateProjectTool;
use Domain\Projects\Resources\ProjectResource;
use Domain\Projects\Tests\Support\SeedsProjects;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateProjectTool::class)]
final class UpdateProjectToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsProjects;

    private const string NEW_NAME = 'Agent journal 6';

    public function test_the_project_changes(): void
    {
        $project = $this->project();

        JournalServer::tool(UpdateProjectTool::class, [
            'project' => $project->id,
            'name' => self::NEW_NAME,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => self::NEW_NAME,
        ]);
    }

    public function test_someone_the_project_does_not_belong_to_cannot_change_it(): void
    {
        $project = $this->project();

        $this->actor();

        $change = [
            'project' => $project->id,
            'name' => self::NEW_NAME,
        ];

        $this->asActor($this->agentActor(), static function () use ($change): void {
            JournalServer::tool(UpdateProjectTool::class, $change)->assertHasErrors();
        });

        $this->assertDatabaseMissing('projects', ['name' => self::NEW_NAME]);

        JournalServer::tool(UpdateProjectTool::class, $change)->assertHasNoErrors();
    }

    public function test_an_agent_changes_a_project_that_another_agent_of_its_person_made(): void
    {
        $this->actor();

        [$maker, $other] = [$this->agentActor(), $this->agentActor()];
        $creating = new CreateProjectCommand(CreateProjectData::new(name: 'Agent journal', folder: '/srv/journal'));
        $project = $this->asActor($maker, fn (): ProjectResource => $this->dispatch($creating));

        $this->asActor($other, static function () use ($project): void {
            JournalServer::tool(UpdateProjectTool::class, [
                'project' => $project->id,
                'name' => self::NEW_NAME,
            ])->assertHasNoErrors();
        });

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => self::NEW_NAME]);
    }
}
