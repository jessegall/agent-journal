<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Mcp\Tools\CopyToolkitTool;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;

#[ToolTest(CopyToolkitTool::class)]
final class CopyToolkitToolTest extends EngineTestCase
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
        $this->importCatalog('two-steps');
        $this->observeTarget('claude');
    }

    public function test_an_agent_copies_a_toolkit_under_a_name_of_its_own(): void
    {
        JournalServer::tool(CopyToolkitTool::class, [
            'toolkit' => 'demo-kit',
            'name' => 'My demo',
        ])->assertHasNoErrors();

        $copy = $this->entryWithKey('my-demo');

        $this->assertSame(1, $copy->version);

        $this->assertSame(
            array_keys($this->entryWithKey('demo-kit')->frozen()->linkedPins()),
            array_keys($copy->frozen()->linkedPins()),
        );
    }
}
