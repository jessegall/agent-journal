<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Toolkits\Mcp\Tools\IndexToolkitsTool;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Override;

#[ToolTest(IndexToolkitsTool::class)]
final class IndexToolkitsToolTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsToolkitEntries;
    use UsesTestCatalogs;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalogue('two-steps');
        $this->observeTarget('claude');
    }

    public function test_the_toolkits_come_with_their_commands_and_the_filter_gives_the_tools(): void
    {
        JournalServer::tool(IndexToolkitsTool::class, [])
            ->assertSee(['"toolkit":"demo-kit"', '"version":1', '"contents":['])
            ->assertDontSee('"toolkit":"extra"');

        JournalServer::tool(IndexToolkitsTool::class, ['filter' => 'tools'])->assertSee('"toolkit":"extra"');
    }
}
