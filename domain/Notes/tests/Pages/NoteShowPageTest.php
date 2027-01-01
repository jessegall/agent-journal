<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Pages;

use Domain\Notes\Commands\UpdateNote\UpdateNoteCommand;
use Domain\Notes\Data\UpdateNoteData;
use Domain\Notes\Http\Pages\NoteShowPage;
use Domain\Notes\Tests\Support\SeedsNotes;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(NoteShowPage::class)]
final class NoteShowPageTest extends EngineTestCase
{
    use OpensRecordMenus;
    use SeedsNotes;

    public function test_the_note_shows_beside_the_list_with_whose_it_is(): void
    {
        $this->actor();

        $note = $this->note($this->project()->id, text: 'Sign in with `ssh deploy@203.0.113.7`.');

        $this->get("/notes/{$note->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('selectedKey', $note->id)
            ->where('title', 'Test server')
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

    public function test_the_menu_edits_copies_and_deletes_the_note(): void
    {
        $this->actor();

        $note = $this->note($this->project()->id);

        $page = $this->get("/notes/{$note->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.1.items.0.label', __('notes.actions.edit'))
                    ->where('groups.1.items.1.label', __('notes.actions.copy_text'))
                    ->where('groups.1.items.1.action.text', '203.0.113.7')
                    ->where('forms.0.fields.0.value', 'Test server')
                    ->where('forms.0.fields.1.value', '203.0.113.7')
                    ->where('forms.0.fields.2.value', $note->projectId->get())
            )));

        $deleteGroup = array_last($this->menuOn($page)['groups']);

        $this->assertSame(__('notes.actions.delete'), $deleteGroup['items'][0]['label']);
        $this->assertSame(
            __('notes.actions.delete_question', ['name' => 'Test server']),
            $deleteGroup['items'][0]['action']['page']['confirm'],
        );
    }
}
