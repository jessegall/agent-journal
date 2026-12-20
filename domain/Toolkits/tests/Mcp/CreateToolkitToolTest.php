<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Toolkits\Mcp\Tools\CreateToolkitTool;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Override;

#[ToolTest(CreateToolkitTool::class)]
final class CreateToolkitToolTest extends EngineTestCase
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

    public function test_an_agent_makes_a_toolkit_of_the_newest_tools_by_their_keys(): void
    {
        JournalServer::tool(CreateToolkitTool::class, [
            'name' => 'Data work',
            'contents' => ['demo-kit', 'extra'],
        ])
            ->assertHasNoErrors()
            ->assertSee('"key":"data-work"');

        $toolkit = $this->entryWithKey('data-work');
        $actual = collect($toolkit->frozen()->linkedPins())->keys()->sort()->values()->all();

        $this->assertSame([
            'demo-kit@1',
            'extra@1',
        ], $actual);
    }

    public function test_a_key_that_is_in_no_list_is_refused_by_its_name(): void
    {
        JournalServer::tool(CreateToolkitTool::class, [
            'name' => 'Data work',
            'contents' => ['nothing-here'],
        ])
            ->assertHasErrors(['nothing-here']);
    }
}
