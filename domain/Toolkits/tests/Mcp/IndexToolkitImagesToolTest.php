<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Engine\Docker\Contracts\DockerService;
use App\Mcp\JournalServer;
use Domain\Toolkits\Mcp\Tools\IndexToolkitImagesTool;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexToolkitImagesTool::class)]
final class IndexToolkitImagesToolTest extends EngineTestCase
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
    }

    public function test_the_images_come_with_their_toolkits_and_the_filter_gives_those_whose_build_failed(): void
    {
        $this->app->make(DockerService::class)->exitCode = 1;

        $failed = $this->createImage('Demo', ['demo-kit']);

        $this->buildImage($failed);

        $build = $this->storedImage($failed)->failedBuild()->get();

        $this->createImage('Fresh');

        JournalServer::tool(IndexToolkitImagesTool::class, [])
            ->assertSee(['"name":"Demo"', '"toolkits":["demo-kit"]', '"state":"failed"', "\"build\":\"{$build->id}\""])
            ->assertSee(['"name":"Fresh"', '"state":"not_built"']);

        JournalServer::tool(IndexToolkitImagesTool::class, ['filter' => 'failed'])
            ->assertSee('"name":"Demo"')
            ->assertDontSee('"name":"Fresh"');
    }
}
