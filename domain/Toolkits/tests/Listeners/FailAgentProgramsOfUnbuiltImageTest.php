<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Listeners;

use App\Engine\Sessions\Events\DriverImageBuildFailed;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Toolkits\Commands\AddAgentProgram\AddAgentProgramCommand;
use Domain\Toolkits\Listeners\FailAgentProgramsOfUnbuiltImage;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsAgentPrograms;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FailAgentProgramsOfUnbuiltImage::class)]
final class FailAgentProgramsOfUnbuiltImageTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsAccounts;
    use SeedsAgentPrograms;
    use UsesTestCatalogues;

    public function test_a_driver_image_that_cannot_be_made_answers_who_waits_on_that_driver(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->observeTarget('codex');
        $this->observeTarget('claude');

        $user = $this->actor()->actorId();
        $agent = $this->agentActor()->actorId();
        $this->importCatalogue('first');
        $this->dispatch(new AddAgentProgramCommand($agent, 'demo', $user));

        event(new DriverImageBuildFailed('claude', 'No Docker.'));
        $this->assertTrue($this->programImage($agent, 'demo')->is_program_awaited);

        event(new DriverImageBuildFailed('codex', 'No Docker.'));
        $this->assertFalse($this->programImage($agent, 'demo')->is_program_awaited);
    }
}
