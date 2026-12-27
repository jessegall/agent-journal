<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Projects\Contracts\WorkingFolderReader;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Commands\StopFolderAgents\StopFolderAgentsCommand;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Events\ProjectFolderAgentCreated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddProjectFolderAgentCommand::class)]
final class AddProjectFolderAgentTest extends EngineTestCase
{
    use AllowsFolderAgents;

    public function test_the_agent_works_there_without_the_tools_of_its_driver(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $agent = $this->newActor();
        $folders = $this->app->make(WorkingFolderReader::class);

        $this->assertTrue($folders->folderOf($agent)->hasDriverTools);

        $this->recordEvents();
        $this->asActor($agent, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));

        $this->assertFalse($folders->folderOf($agent)->hasDriverTools);
        $this->assertSame([], $folders->folderOf($agent)->mounts);
        $this->assertRaised(ProjectFolderAgentCreated::class);
    }

    public function test_a_folder_where_no_agent_may_work_is_refused(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());

        $this->dispatch(new StopFolderAgentsCommand($project->id, ShownLinkData::ofProject($project->fresh())));

        $this->expectExceptionObject(ProjectRefused::folderAgentsNotAllowed());

        $this->dispatch(new AddProjectFolderAgentCommand($project->id));
    }
}
