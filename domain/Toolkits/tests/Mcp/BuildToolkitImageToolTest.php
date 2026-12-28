<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Mcp\Tools\BuildToolkitImageTool;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BuildToolkitImageTool::class)]
final class BuildToolkitImageToolTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsToolkitImages;
    use UsesTestCatalogues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalogue('two-steps');
        $this->observeTarget('claude');
        $this->observeTarget('codex');
        $this->holdBuilds();
    }

    public function test_an_agent_builds_an_image_as_its_toolkits_are_now(): void
    {
        $image = $this->createImage('Demo', ['demo-kit']);

        JournalServer::tool(BuildToolkitImageTool::class, ['image' => $image->id])->assertHasNoErrors();

        $stored = $this->storedImage($image);

        $this->assertSame(['demo-kit@1'], $stored->build_pins);
        $this->assertTrue($stored->status->isNot(ImageStatus::NotBuilt));
        $builds = $this->buildsOfImage($image);
        $this->assertNotEmpty($builds);

        foreach ($builds as $build) {
            $this->assertSame(BuildStatus::Queued, $build->status);
            Queue::assertPushed(RunToolkitBuild::class, static fn (RunToolkitBuild $job): bool => $job->buildId === $build->id);
        }
    }

    public function test_an_image_without_toolkits_is_refused(): void
    {
        $image = $this->createImage('Empty');

        JournalServer::tool(BuildToolkitImageTool::class, ['image' => $image->id])
            ->assertHasErrors([ToolkitRefused::emptyImage()->getMessage()]);
    }
}
