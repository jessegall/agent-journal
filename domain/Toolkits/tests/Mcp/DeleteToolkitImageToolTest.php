<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Toolkits\Mcp\Tools\DeleteToolkitImageTool;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteToolkitImageTool::class)]
final class DeleteToolkitImageToolTest extends EngineTestCase
{
    use SeedsToolkitImages;

    public function test_an_agent_deletes_an_image(): void
    {
        $this->actor();

        $image = $this->createImage('Web tools');

        JournalServer::tool(DeleteToolkitImageTool::class, ['image' => $image->id])->assertHasNoErrors();

        $this->assertSame(0, ToolkitImage::query()->count());
    }
}
