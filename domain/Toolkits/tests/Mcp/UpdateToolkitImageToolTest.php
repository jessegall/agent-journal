<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Toolkits\Mcp\Tools\UpdateToolkitImageTool;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateToolkitImageTool::class)]
final class UpdateToolkitImageToolTest extends EngineTestCase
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

    public function test_an_agent_changes_the_toolkits_of_an_image_and_keeps_its_name_without_a_build(): void
    {
        $image = $this->createImage('Web tools');

        JournalServer::tool(UpdateToolkitImageTool::class, [
            'image' => $image->id,
            'toolkits' => ['demo-kit'],
        ])
            ->assertHasNoErrors();

        $stored = $this->storedImage($image);

        $this->assertSame(['demo-kit'], $stored->toolkits);
        $this->assertSame('Web tools', $stored->name);
        $this->assertTrue($stored->isChanged());
        $this->assertTrue($stored->build_digest->isEmpty());
    }

    public function test_an_agent_renames_an_image_and_keeps_its_toolkits(): void
    {
        $image = $this->createImage('Web tools', ['demo-kit']);

        JournalServer::tool(UpdateToolkitImageTool::class, ['image' => $image->id, 'name' => 'Frontend'])
            ->assertHasNoErrors();

        $this->assertSame('Frontend', $this->storedImage($image)->name);
        $this->assertSame(['demo-kit'], $this->storedImage($image)->toolkits);
    }

    public function test_an_image_that_does_not_exist_is_refused(): void
    {
        JournalServer::tool(UpdateToolkitImageTool::class, ['image' => 'nothing-here', 'name' => 'Frontend'])
            ->assertHasErrors();
    }
}
