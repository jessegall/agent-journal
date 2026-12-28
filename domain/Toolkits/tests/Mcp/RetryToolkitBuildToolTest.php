<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Engine\Docker\Contracts\DockerService;
use App\Mcp\JournalServer;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Images\ToolkitImageInstaller;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Mcp\Tools\RetryToolkitBuildTool;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RetryToolkitBuildTool::class)]
final class RetryToolkitBuildToolTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsToolkitEntries;
    use UsesTestCatalogues;

    #[Override]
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

        $docker->exitCode = 1;

        $this->requestBuild(['demo-kit@1']);

        $this->assertTrue($this->buildsOf(['demo-kit@1'])->sole()->status->is(BuildStatus::Failed));

        $docker->exitCode = 0;

        $build = $this->buildsOf(['demo-kit@1'])->sole();
        $this->holdBuilds();

        JournalServer::tool(RetryToolkitBuildTool::class, ['build' => $build->id])->assertHasNoErrors();

        $this->assertSame(BuildStatus::Queued, $build->refresh()->status);

        $job = Queue::pushed(RunToolkitBuild::class)->sole();
        $this->assertSame($build->id, $job->buildId);
        $job->handle($this->app->make(ToolkitImageInstaller::class));

        $this->assertTrue($this->buildsOf(['demo-kit@1'])->sole()->status->is(BuildStatus::Ready));
    }

    public function test_a_build_that_is_ready_is_refused(): void
    {
        $this->requestBuild(['demo-kit@1']);

        $build = $this->buildsOf(['demo-kit@1'])->sole();

        JournalServer::tool(RetryToolkitBuildTool::class, ['build' => $build->id])->assertHasErrors([
            ToolkitRefused::buildReady()->getMessage(),
        ]);
    }
}
