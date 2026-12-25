<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Notes\Mcp\Tools\UpdateNoteTool;
use Domain\Notes\Models\Note;
use Domain\Notes\Tests\Support\SeedsNotes;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(UpdateNoteTool::class)]
final class UpdateNoteToolTest extends EngineTestCase
{
    use AssertsRecordOwners;
    use SeedsNotes;

    public function test_the_tool_changes_only_what_it_was_given(): void
    {
        $this->actor();

        $note = $this->note($this->project()->id);

        JournalServer::tool(UpdateNoteTool::class, [
            'note' => $note->id,
            'text' => '203.0.113.8',
        ])->assertHasNoErrors();

        $changed = Note::query()->sole();

        $this->assertSame(['Test server', '203.0.113.8'], [$changed->title, $changed->text]);
    }

    public function test_only_its_owner_the_agents_above_it_and_users_may_use_it(): void
    {
        $this->assertOnlyForOwners(UpdateNoteTool::class, fn (): array => [
            'note' => $this->note($this->project()->id)->id,
            'text' => '203.0.113.8',
        ]);
    }
}
