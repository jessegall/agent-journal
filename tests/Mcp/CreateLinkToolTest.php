<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use App\Mcp\Tools\CreateLinkTool;
use App\Mcp\Tools\DeleteLinkTool;

#[ToolTest(CreateLinkTool::class)]
final class CreateLinkToolTest extends EngineTestCase
{
    public function test_two_records_are_linked_and_unlinked(): void
    {
        $actor = $this->actor();

        JournalServer::tool(CreateLinkTool::class, [
            'source' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
            'target' => 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB',
        ])
            ->assertHasNoErrors();

        $this->assertDatabaseCount('record_links', 1);

        JournalServer::tool(CreateLinkTool::class, [
            'source' => 'task:9999999',
            'target' => 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB',
        ])
            ->assertHasErrors();

        $link = $this->dispatch(new CreateLinkCommand('task:01JCCCCCCCCCCCCCCCCCCCCCCC', 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB'));

        JournalServer::tool(DeleteLinkTool::class, ['link' => $link->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('record_links', ['id' => $link->id]);
    }
}
