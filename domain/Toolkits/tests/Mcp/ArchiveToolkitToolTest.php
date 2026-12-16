<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Mcp\Tools\ArchiveToolkitTool;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;

#[ToolTest(ArchiveToolkitTool::class)]
final class ArchiveToolkitToolTest extends EngineTestCase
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

    public function test_an_agent_takes_a_toolkit_out_of_the_list_once_nothing_has_it(): void
    {
        $this->createEntry('mine', 'toolkit', $this->kitValue(['extra@1']));
        $this->createEntry('outer', 'toolkit', $this->kitValue([], ['mine@1']));

        JournalServer::tool(ArchiveToolkitTool::class, [
            'toolkit' => 'mine',
            'version' => 1,
        ])->assertHasErrors(['outer']);

        JournalServer::tool(ArchiveToolkitTool::class, ['toolkit' => 'outer', 'version' => 1])->assertHasNoErrors();
        JournalServer::tool(ArchiveToolkitTool::class, ['toolkit' => 'mine', 'version' => 1])->assertHasNoErrors();

        $this->assertSame(0, ToolkitEntry::query()->available()->withKeys(['mine', 'outer'])->count());
    }
}
