<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\StopFolderAgents\StopFolderAgentsCommand;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Events\ProjectLinkAgentsStopped;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopFolderAgentsCommand::class)]
final class StopFolderAgentsTest extends EngineTestCase
{
    use AllowsFolderAgents;

    public function test_the_key_of_the_agents_goes_and_the_folder_stays_linked(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());

        $this->recordEvents();

        $this->dispatch(new StopFolderAgentsCommand($project->id, ShownLinkData::ofProject($project->fresh())));

        $this->assertTrue($this->linkOf($project)->agentsKey()->isEmpty());
        $this->assertTrue($this->linkOf($project)->key()->isDefined());
        $this->assertRaised(ProjectLinkAgentsStopped::class);
    }
}
