<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Toolkits\Mcp\Tools\CopyToolkitTool;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Override;

#[ToolTest(CopyToolkitTool::class)]
final class CopyToolkitToolTest extends EngineTestCase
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

    public function test_an_agent_copies_a_toolkit_under_a_new_name(): void
    {
        JournalServer::tool(CopyToolkitTool::class, [
            'toolkit' => 'demo-kit',
            'name' => 'My demo',
        ])->assertHasNoErrors();

        $copy = $this->entryWithKey('my-demo');

        $this->assertSame(1, $copy->version);

        $expected = array_keys($this->entryWithKey('demo-kit')->frozen()->linkedPins());
        $actual = array_keys($copy->frozen()->linkedPins());

        $this->assertSame(
            $expected,
            $actual,
        );
    }
}
