<?php

declare(strict_types=1);

namespace Tests\Http\Dialogs;

use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\DialogObject;
use App\Http\Dialogs\OpenDialogReader;
use Domain\Projects\Http\Dialogs\FolderProjectDialog;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(OpenDialogReader::class)]
final class OpenDialogReaderTest extends EngineTestCase
{
    public function test_a_page_without_an_open_dialog_sends_none(): void
    {
        $this->actor();

        $this->get(route('projects.index'))->assertInertia(fn (AssertableInertia $page) => $page->missing('dialog'));
    }

    public function test_a_dialog_opens_over_any_page_and_nothing_of_that_page_is_read(): void
    {
        $this->actor();

        $dialog = DialogReferenceData::to(FolderProjectDialog::class);

        $this->assertDialog(route('tasks.index'), $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.openedAs.key', $dialog->key)
            ->has('dialog.layout')
            ->missing('dialog.folderListing')
            ->missing('frame'));
    }

    public function test_a_dialog_nothing_names_is_not_found(): void
    {
        $this->actor();

        $this->assertDialogNotFound(route('projects.index'), DialogReferenceData::to(DialogObject::class));
    }
}
