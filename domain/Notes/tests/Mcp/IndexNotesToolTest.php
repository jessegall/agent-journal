<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Mcp;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Notes\Commands\MoveNotesOfProject\MoveNotesOfProjectCommand;
use Domain\Notes\Http\Filters\NoteListFilter;
use Domain\Notes\Mcp\Tools\IndexNotesTool;
use Domain\Notes\Tests\Support\SeedsNotes;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexNotesTool::class)]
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

    public function test_each_note_names_whose_it_is_also_when_it_is_found_by_its_number(): void
    {
        $user = $this->actor();
        $note = $this->note($this->project()->id, 'Mail settings');
        $owner = '"owner":"'.$user->name().'"';

        $this->workIn(new None());

        JournalServer::tool(IndexNotesTool::class, [])->assertSee($owner);
        JournalServer::tool(IndexNotesTool::class, ['number' => $note->number])->assertSee($owner);
    }

    public function test_an_agent_in_a_project_lists_the_notes_that_belong_to_none(): void
    {
        $this->actor();

        $project = $this->project();
        $gone = $this->project('Stock');

        $this->note($project->id, 'Mail settings');
        $this->note($gone->id, 'Who to call');
        $this->dispatch(new MoveNotesOfProjectCommand($gone->id));
        $this->workIn(new Some($project->id));

        $withoutProject = ['filter' => NoteListFilter::WithoutProject->value];

        JournalServer::tool(IndexNotesTool::class, $withoutProject)
            ->assertSee(['"title":"Who to call"', '"total":1']);

        JournalServer::tool(IndexNotesTool::class, [...$withoutProject, 'project' => $project->id])
            ->assertHasErrors([__('notes.refused.filter_against_project')]);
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
