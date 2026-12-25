<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Pages;

use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Notes\Commands\UpdateNote\UpdateNoteCommand;
use Domain\Notes\Data\UpdateNoteData;
use Domain\Notes\Http\Pages\NoteShowPage;
use Domain\Notes\Resources\NoteResource;
use Domain\Notes\Tests\Support\SeedsNotes;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(NoteShowPage::class)]
final class NoteShowPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsNotes;

    public function test_the_note_shows_beside_the_list_with_whose_it_is(): void
    {
        $this->actor();

        $note = $this->note($this->project()->id, text: 'Sign in with `ssh deploy@203.0.113.7`.');

        $this->get("/notes/{$note->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('selectedKey', $note->id)
            ->where('reader.title', 'Test server')
            ->where('reader.meta', __('notes.reader.meta', ['number' => $note->number]))
            ->where('reader.bodyHtml', str_contains(?, '<code>'))
            ->has('reader.fields', 3)
            ->where('reader.fields.0.value', 'Webshop')
            ->where('reader.titleLine', [__('notes.reader.project'), __('notes.reader.added')]));

        $this->dispatch(new UpdateNoteCommand($note->id, UpdateNoteData::new(title: 'Server')));

        $this->get("/notes/{$note->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('reader.fields', 5)
            ->where('reader.titleLine', [__('notes.reader.project'), __('notes.reader.changed')]));
    }

    public function test_the_note_of_an_agent_names_its_chat_and_who_it_is_shared_with(): void
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');
        [$writer, $other] = [$this->agentOn($accountId), $this->agentOn($accountId)];

        $this->domain(InboxesApi::class)->createFor($user, 'Spring stock', [$user, $writer]);

        $note = $this->asActor($writer, fn (): NoteResource => $this->note($this->project()->id));

        $this->dispatch(new ShareRecordCommand("note:{$note->id}", Audience::ofActor($other->actorId)));

        $this->get("/notes/{$note->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.pills.0.value', 'Spring stock')
            ->where('reader.pills.0.detail', $writer->name)
            ->has('reader.pills.0.actions', 3)
            ->where('reader.pills.1.title', 'Shared')
            ->where('reader.pills.1.value', $other->name));
    }

    public function test_the_menu_edits_copies_and_deletes_the_note(): void
    {
        $this->actor();

        $note = $this->note($this->project()->id);

        $this->get("/notes/{$note->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.menu.groups.1.items.0.label', __('notes.actions.edit'))
            ->where('reader.menu.groups.1.items.1.label', __('notes.actions.copy_text'))
            ->where('reader.menu.groups.1.items.1.action.text', '203.0.113.7')
            ->where('reader.menu.groups.4.items.0.label', __('notes.actions.delete'))
            ->where('reader.menu.groups.4.items.0.action.page.confirmLine', 'Test server')
            ->where('reader.menu.forms.0.fields.0.value', 'Test server')
            ->where('reader.menu.forms.0.fields.1.value', '203.0.113.7')
            ->where('reader.menu.forms.0.fields.2.value', $note->projectId->get()));
    }
}
