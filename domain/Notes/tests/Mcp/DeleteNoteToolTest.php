<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Notes\Mcp\Tools\DeleteNoteTool;
use Domain\Notes\Tests\Support\SeedsNotes;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(DeleteNoteTool::class)]
final class DeleteNoteToolTest extends EngineTestCase
{
    use SeedsNotes;

    public function test_the_tool_deletes_the_note(): void
    {
        $this->actor();

        $note = $this->note($this->project()->id);

        JournalServer::tool(DeleteNoteTool::class, ['note' => $note->id])->assertHasNoErrors();

        $this->assertDatabaseCount('notes', 0);
    }
}
