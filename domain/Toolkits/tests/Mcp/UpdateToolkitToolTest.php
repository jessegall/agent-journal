<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Mcp\Tools\UpdateToolkitTool;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;

#[ToolTest(UpdateToolkitTool::class)]
final class UpdateToolkitToolTest extends EngineTestCase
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

    public function test_an_agent_changes_a_toolkit_made_here_into_its_next_version(): void
    {
        $this->createEntry('mine', 'toolkit', $this->kitValue(['extra@1']));

        JournalServer::tool(UpdateToolkitTool::class, [
            'toolkit' => 'mine',
            'version' => 1,
            'contents' => [
                'extra',
                'demo-kit',
            ],
        ])
            ->assertHasNoErrors();

        $toolkit = $this->entryWithKey('mine');

        $this->assertSame(2, $toolkit->version);
        $this->assertCount(2, $toolkit->frozen()->linkedPins());

        JournalServer::tool(UpdateToolkitTool::class, ['toolkit' => 'mine', 'version' => 1, 'contents' => ['extra']])
            ->assertHasErrors([ToolkitRefused::stale()->getMessage()]);
    }

    public function test_a_toolkit_that_comes_with_the_journal_is_not_changed(): void
    {
        JournalServer::tool(UpdateToolkitTool::class, [
            'toolkit' => 'demo-kit',
            'version' => 1,
            'contents' => [
                'extra',
            ],
        ])
            ->assertHasErrors([ToolkitRefused::shipped()->getMessage()]);
    }
}
