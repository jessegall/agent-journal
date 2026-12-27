<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Mcp;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Notes\Mcp\Tools\CreateNoteTool;
use Domain\Notes\Models\Note;
use Domain\Notes\Tests\Support\SeedsNotes;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateNoteTool::class)]
final class CreateNoteToolTest extends EngineTestCase
{
    use SeedsNotes;

    public function test_the_tool_keeps_a_note_with_the_project_of_the_work(): void
    {
        $this->actor();

        $this->workIn(new Some($this->project()->id));

        JournalServer::tool(CreateNoteTool::class, [
            'title' => 'Test server',
            'text' => '203.0.113.7',
        ])->assertHasNoErrors();

        $this->assertSame('203.0.113.7', Note::query()->sole()->text);
    }

    public function test_a_note_can_stand_outside_every_project(): void
    {
        $this->actor();

        $this->workIn(new Some($this->project()->id));

        JournalServer::tool(CreateNoteTool::class, [
            'title' => 'Test server',
            'text' => '203.0.113.7',
            'project' => 'none',
        ])->assertHasNoErrors();

        $this->assertTrue(Note::query()->sole()->project_id->isEmpty());
    }

    public function test_without_a_project_the_agent_reads_what_to_do(): void
    {
        $this->actor();

        $this->workIn(new None());

        JournalServer::tool(CreateNoteTool::class, [
            'title' => 'Test server',
            'text' => '203.0.113.7',
        ])->assertHasErrors([__('notes.prompts.refused.name_project')]);
    }
}
