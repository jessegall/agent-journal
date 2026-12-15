<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use App\Mcp\Tools\DeleteLinkTool;

#[ToolTest(DeleteLinkTool::class)]
final class DeleteLinkToolTest extends EngineTestCase
{
    public function test_a_link_is_deleted(): void
    {
        $this->actor();

        $link = $this->dispatch(new CreateLinkCommand('task:01JAAAAAAAAAAAAAAAAAAAAAAA', 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB'));

        JournalServer::tool(DeleteLinkTool::class, ['link' => $link->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('record_links', ['id' => $link->id]);
    }

    public function test_the_link_is_required(): void
    {
        $this->actor();

        JournalServer::tool(DeleteLinkTool::class, [])->assertHasErrors();
    }
}
