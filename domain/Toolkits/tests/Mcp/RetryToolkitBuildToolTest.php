<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Mcp\Tools\RetryToolkitBuildTool;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;

#[ToolTest(RetryToolkitBuildTool::class)]
final class RetryToolkitBuildToolTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use SeedsToolkitEntries;
    use UsesTestCatalogs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalogue('two-steps');
        $this->observeTarget('claude');
    }

    public function test_an_agent_builds_a_failed_image_again(): void
    {
        $docker = $this->app->make(DockerService::class);
        $profile = $this->profile();

        $docker->exitCode = 1;

        $this->saveKits($profile, 0, ['demo-kit@1']);

        $this->assertTrue($this->buildsOf($profile)->sole()->status->is(BuildStatus::Failed));

        $docker->exitCode = 0;

        JournalServer::tool(RetryToolkitBuildTool::class, ['profile' => $profile->number])->assertHasNoErrors();

        $this->assertTrue($this->buildsOf($profile)->sole()->status->is(BuildStatus::Ready));
    }

    public function test_a_profile_with_only_the_base_has_nothing_to_build(): void
    {
        JournalServer::tool(RetryToolkitBuildTool::class, ['profile' => $this->profile()->number])
            ->assertHasErrors([ToolkitRefused::noBuild()->getMessage()]);
    }
}
