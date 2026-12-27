<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\AllowFolderAgents\AllowFolderAgentsCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Events\ProjectLinkAgentsAllowed;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AllowFolderAgentsCommand::class)]
final class AllowFolderAgentsTest extends EngineTestCase
{
    use AllowsFolderAgents;

    public function test_a_linked_folder_gets_a_key_for_agents_beside_its_own(): void
    {
        $this->recordEvents();

        $project = $this->projectWithFolderAgents($this->actor());
        $link = $this->linkOf($project);

        $this->assertNotSame($link->key()->get(), $this->agentsKeyOf($project));
        $this->assertRaised(ProjectLinkAgentsAllowed::class);
    }

    public function test_a_link_without_a_folder_is_refused(): void
    {
        [$project] = $this->waitingProjectWithoutFolder($this->actor());

        $this->expectExceptionObject(ProjectRefused::notLinked());

        $this->dispatch(new AllowFolderAgentsCommand($project->id));
    }

    public function test_another_folder_does_not_take_over_the_yes(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());

        $this->travel(1)->minutes();

        $this->dispatch(new CreateProjectLinkCommand($project->id));

        $code = $project->links()->waitingForMachine()->sole()->oneTimeCode()->get();

        $this->sendReport($project, $code, '/Users/someone/another');

        $this->assertTrue($this->linkOf($project)->agentsKey()->isEmpty());
    }
}
