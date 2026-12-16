<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Mcp\Tools\IndexToolkitsTool;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;

#[ToolTest(IndexToolkitsTool::class)]
final class IndexToolkitsToolTest extends EngineTestCase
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

    public function test_the_toolkits_come_with_their_commands_and_the_filter_gives_the_tools(): void
    {
        JournalServer::tool(IndexToolkitsTool::class, [])
            ->assertSee(['"toolkit":"demo-kit"', '"version":1', '"contents":['])
            ->assertDontSee('"toolkit":"extra"');

        JournalServer::tool(IndexToolkitsTool::class, ['filter' => 'tools'])->assertSee('"toolkit":"extra"');
    }
}
