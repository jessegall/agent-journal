<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Notes\Mcp\Tools\DeleteNoteTool;
use Domain\Notes\Tests\Support\SeedsNotes;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(DeleteNoteTool::class)]
final class DeleteNoteToolTest extends EngineTestCase
{
    use AssertsRecordOwners;
    use SeedsNotes;

    public function test_the_tool_deletes_the_note(): void
    {
        $this->actor();

        $note = $this->note($this->project()->id);

        JournalServer::tool(DeleteNoteTool::class, ['note' => $note->id])->assertHasNoErrors();

        $this->assertDatabaseCount('notes', 0);
    }

    public function test_only_its_owner_the_agents_above_it_and_users_may_use_it(): void
    {
        $this->assertOnlyForOwners(DeleteNoteTool::class, fn (): array => ['note' => $this->note($this->project()->id)->id]);
    }
}
