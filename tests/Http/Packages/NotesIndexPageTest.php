<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\TestExtension\Commands\CreateNote\CreateNoteCommand;
use Domain\TestExtension\Http\Pages\NotesIndexPage;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

/**
 * The domain of a Composer package runs as one of the journal's own once config/journal.php lists it.
 */
#[PageTest(NotesIndexPage::class)]
final class NotesIndexPageTest extends EngineTestCase
{
    public function test_a_note_made_with_the_form_shows_on_the_page(): void
    {
        // The other tests keep a database without the table of this package.
        $this->artisan('migrate');

        $this->actor();

        $this->post(ReaderActionAddress::withoutRecord(CreateNoteCommand::class), ['title' => 'Buy milk'])
            ->assertSessionHasNoErrors();

        $this->get('/notes')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Notes')
            ->where('frame.forms.0.dialog.key', DialogReferenceData::to(CreateNoteCommand::class)->key)
            ->where('frame.topComponent.owner', 'TestExtension')
            ->where('frame.topComponent.path', 'components/NewestNote')
            ->has('results.items', 1)
            ->where('results.items.0.label', 'Buy milk'));
    }

    public function test_the_words_of_the_package_replace_those_of_the_journal(): void
    {
        $this->assertSame('Conversations', __('chat.navigation.label.chats'));
        $this->assertSame('Notes', __('test_extension.navigation.label'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
