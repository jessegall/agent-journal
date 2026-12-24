<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Mcp\Tools\UpdateProjectTool;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(UpdateProjectTool::class)]
final class UpdateProjectToolTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SAMPLE_AGENT_JOURNAL_6 = 'Agent journal 6';

    public function test_the_project_changes(): void
    {
        $project = $this->project();

        JournalServer::tool(UpdateProjectTool::class, [
            'project' => $project->id,
            'name' => self::SAMPLE_AGENT_JOURNAL_6,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => self::SAMPLE_AGENT_JOURNAL_6,
        ]);
    }

    public function test_someone_the_project_does_not_belong_to_cannot_change_it(): void
    {
        $project = $this->project();

        $this->asActor($this->newActor(), static function () use ($project): void {
            JournalServer::tool(UpdateProjectTool::class, [
                'project' => $project->id,
                'name' => self::SAMPLE_AGENT_JOURNAL_6,
            ])->assertHasErrors();
        });

        $this->assertDatabaseMissing('projects', ['name' => self::SAMPLE_AGENT_JOURNAL_6]);
    }

    public function test_an_agent_changes_a_project_that_another_agent_of_its_person_made(): void
    {
        $project = $this->project();
        $personId = $this->newActor()->actorId();
        [$maker, $other] = [$this->agentActor(), $this->agentActor()];

        Agent::query()
            ->whereIn('actor_id', [$maker->actorId(), $other->actorId()])
            ->update(['owner_actor_id' => $personId]);
        Project::query()->whereKey($project->id)->update(['actor_id' => $maker->actorId()]);

        $this->asActor($other, static function () use ($project): void {
            JournalServer::tool(UpdateProjectTool::class, [
                'project' => $project->id,
                'name' => self::SAMPLE_AGENT_JOURNAL_6,
            ])->assertHasNoErrors();
        });

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => self::SAMPLE_AGENT_JOURNAL_6]);
    }

    private function project(): ProjectResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateProjectCommand(
                CreateProjectData::new(name: 'Agent journal', folder: '/Users/someone/projects/agent-journal'),
            ),
        );
    }
}
