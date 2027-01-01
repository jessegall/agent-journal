<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Toolkits\Mcp\Tools\SaveCustomToolTool;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SaveCustomToolTool::class)]
final class SaveCustomToolToolTest extends EngineTestCase
{
    use SeedsToolkitImages;
    use UsesTestCatalogues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->importCatalogue('two-steps');
    }

    public function test_an_agent_only_proposes_a_tool_of_its_own_install_lines(): void
    {
        $image = $this->createImage('Web tools', ['demo-kit']);

        JournalServer::tool(SaveCustomToolTool::class, [
            'image' => $image->id,
            'name' => 'rsync',
            'lines' => 'RUN apt-get update && apt-get install -y --no-install-recommends rsync',
            'check' => 'rsync --version',
            'reason' => 'The tests copy files.',
        ])->assertHasNoErrors();

        $this->assertSame(['demo-kit'], $this->storedImage($image)->toolkits);
        $this->assertFalse(ToolkitEntry::query()->available()->withKeys(['rsync'])->exists());
        $this->assertSame($image->id, ToolkitImageProposal::query()->sole()->image_id);
    }

    public function test_a_tool_without_install_lines_is_refused(): void
    {
        $image = $this->createImage('Web tools', ['demo-kit']);

        JournalServer::tool(SaveCustomToolTool::class, [
            'image' => $image->id,
            'name' => 'rsync',
            'lines' => '',
            'check' => 'rsync --version',
            'reason' => 'The tests copy files.',
        ])->assertHasErrors();

        $this->assertSame(['demo-kit'], $this->storedImage($image)->toolkits);
    }
}
