<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Mcp;

use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Notes\Mcp\Tools\IndexNotesTool;
use Domain\Notes\Tests\Support\SeedsNotes;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(IndexNotesTool::class)]
final class IndexNotesToolTest extends EngineTestCase
{
    use SeedsNotes;

    public function test_the_notes_of_the_project_of_the_work_come_by_title_a_page_at_a_time(): void
    {
        $this->actor();

        $project = $this->project();

        $this->note($project->id, 'test server');
        $this->note($project->id, 'Mail settings', 'smtp.shop.example');
        $this->note($this->project('Stock')->id, 'Staging database');

        $this->workIn(new Some($project->id));

        JournalServer::tool(IndexNotesTool::class, ['page_size' => 1])
            ->assertSee(['"title":"Mail settings"', '"line":"smtp.shop.example"', '"project":"Webshop"', '"total":2'])
            ->assertDontSee(['test server', 'Staging database']);
    }

    public function test_another_project_or_a_number_finds_a_note_elsewhere(): void
    {
        $this->actor();

        $other = $this->project('Stock');
        $note = $this->note($other->id, 'Staging database', '203.0.113.24, port 5432');

        $this->workIn(new Some($this->project()->id));

        JournalServer::tool(IndexNotesTool::class, [])->assertSee('"total":0');
        JournalServer::tool(IndexNotesTool::class, ['project' => $other->id])->assertSee('Staging database');

        JournalServer::tool(IndexNotesTool::class, ['number' => $note->number])
            ->assertSee('"text":"203.0.113.24, port 5432"');
    }
}
