<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Data\DialogReferenceData;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Http\Pages\DocumentShowPage;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

#[PageTest(DocumentShowPage::class)]
final class DocumentShowPageTest extends EngineTestCase
{
    private const string TITLE = 'Roadmap';

    public function test_the_document_shows_beside_the_list(): void
    {
        $document = $this->document();

        $this->get("/documents/{$document->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $document->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', __('documents.from_document.with_meta', ['number' => $document->number]))
            ->where('reader.title', $document->title)
            ->where('reader.subtitle', $document->abstract->get())
            ->missing('reader.state')
            ->where('reader.contextMenu.mark', "record/document:{$document->id}")
            ->where('reader.menu.groups.0.items.0.label', 'Edit')
            ->where('reader.menu.groups', fn (Collection $groups): bool => $groups->last()['key'] === 'delete')
            ->where('reader.menu.forms.0.fields.2.value', '# Domain blueprint')
            ->where('reader.fields', [])
            ->where('reader.factSections.0.title', 'History')
            ->where('reader.factSections.0.lines.0.text', 'Revision 1')
            ->where('reader.outline.title', __('documents.reader_outline'))
            ->where('reader.outline.entries.0.text', 'Domain blueprint')
            ->where('reader.outline.entries.0.level', 1)
            ->where('reader.bodyHtml', str_contains(?, 'id="heading-domain-blueprint"')));
    }

    public function test_the_edit_form_gives_the_document_the_title_it_sends(): void
    {
        $this->actor();

        $document = $this->document();
        $forms = $this->get("/documents/{$document->id}")->inertiaProps('reader.menu.forms');

        $edit = array_find(
            $forms,
            static fn (array $form): bool => $form['dialog']['key'] === DialogReferenceData::to(
                UpdateDocumentCommand::class,
            )->key,
        );

        $values = array_column($edit['fields'], 'value', 'name');

        $this->from("/documents/{$document->id}")->post($edit['url'], [
            ...$values,
            'title' => self::TITLE,
        ])->assertRedirect("/documents/{$document->id}");

        $this->assertSame(self::TITLE, Document::query()->findOrFail($document->id)->asResource()->title);
    }

    public function test_an_unknown_document_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/documents/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function document(): DocumentResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    title: 'Domain blueprint',
                    abstract: 'How every domain is built.',
                    body: '# Domain blueprint',
                ),
            ),
        );
    }

    public function test_a_code_block_in_the_text_has_a_menu_that_copies_it(): void
    {
        $this->actor();

        $code = implode("\n", ['first();', '']);

        $document = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    title: 'Plan',
                    abstract: 'What we do next.',
                    body: implode("\n", ['Run this:', '', '    first();']),
                ),
            ),
        );

        $this->get("/documents/{$document->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.textBlocks.1.code.key', "document:{$document->id}#1")
            ->where('reader.textBlocks.1.code.code', $code)
            ->where('reader.textBlocks.1.code.menu.groups.0.items.0.action.text', $code)
            ->where('reader.factSections.0.lines.0.text', 'Revision 1'));
    }

    public function test_the_history_lists_the_newest_revision_first(): void
    {
        $this->actor();

        $document = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(title: 'Plan', abstract: 'What we do next.', body: 'First text.'),
            ),
        );

        $this->dispatch(new UpdateDocumentCommand($document->id, UpdateDocumentData::new(body: 'Second text.')));

        $this->get("/documents/{$document->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('reader.factSections.0.lines', 2)
            ->where('reader.factSections.0.lines.0.text', 'Revision 2'));
    }
}
