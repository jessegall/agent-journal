<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Mcp\Tools\CreateToolkitImageTool;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateToolkitImageTool::class)]
final class CreateToolkitImageToolTest extends EngineTestCase
{
    use UsesTestCatalogues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->importCatalogue('two-steps');
    }

    public function test_an_agent_makes_an_image_of_toolkits_that_is_not_built_yet(): void
    {
        JournalServer::tool(CreateToolkitImageTool::class, [
            'name' => 'Web tools',
            'toolkits' => ['demo-kit'],
        ])->assertHasNoErrors();

        $image = ToolkitImage::query()->sole();

        $this->assertSame('Web tools', $image->name);
        $this->assertSame(['demo-kit'], $image->toolkits);
        $this->assertTrue($image->status->is(ImageStatus::NotBuilt));
    }

    public function test_an_image_without_a_name_is_refused(): void
    {
        JournalServer::tool(CreateToolkitImageTool::class, ['name' => ' '])->assertHasErrors();

        $this->assertFalse(ToolkitImage::query()->exists());
    }
}
