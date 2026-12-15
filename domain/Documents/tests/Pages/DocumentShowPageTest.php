<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsApi;
use Domain\Documents\Http\Pages\DocumentShowPage;
use Domain\Documents\Resources\DocumentResource;
use Inertia\Testing\AssertableInertia;

#[Tests(DocumentShowPage::class)]
final class DocumentShowPageTest extends EngineTestCase
{
    public function test_the_document_shows_beside_the_list(): void
    {
        $document = $this->document();

        $this->get("/documents/{$document->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $document->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', __('documents.from_document.with_meta', ['number' => $document->number]))
            ->where('reader.title', $document->title)
            ->where('reader.subtitle', $document->abstract)
            ->where('reader.state.label', 'Open')
            ->where('reader.contextMenu', "record/document:{$document->id}")
            ->where('reader.menu.groups.0.items.0.label', 'Edit')
            ->where('reader.menu.groups.3.key', 'comments.create')
            ->where('reader.menu.groups.4.key', 'delete')
            ->where('reader.menu.groups.4.items.0.dangerous', true)
            ->where('reader.menu.forms.0.fields.2.value', '# Domain blueprint')
            ->where('reader.fields.0.value', '1')
            ->where('reader.sections.0.title', 'History')
            ->where('reader.sections.0.lines.0.text', 'Revision 1')
            ->where('reader.outline.title', __('documents.reader_outline'))
            ->where('reader.outline.entries.0.text', 'Domain blueprint')
            ->where('reader.outline.entries.0.level', 1)
            ->where('reader.bodyHtml', fn (string $html): bool => str_contains($html, 'id="heading-domain-blueprint"')));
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

        return $this->domain(DocumentsApi::class)->create(CreateDocumentData::from([
            'title' => 'Domain blueprint',
            'abstract' => 'How every domain is built.',
            'body' => '# Domain blueprint',
        ]));
    }

    public function test_a_code_block_in_the_text_has_a_menu_that_copies_it(): void
    {
        $this->actor();

        $code = implode("\n", ['first();', '']);

        $document = $this->domain(DocumentsApi::class)->create(CreateDocumentData::from([
            'title' => 'Plan',
            'abstract' => 'What we do next.',
            'body' => implode("\n", ['Run this:', '', '    first();']),
        ]));

        $this->get("/documents/{$document->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.textBlocks.1.code.key', "document:{$document->id}#1")
            ->where('reader.textBlocks.1.code.code', $code)
            ->where('reader.textBlocks.1.code.menu.groups.0.items.0.action.text', $code)
            ->where('reader.sections.0.lines.0.text', 'Revision 1'));
    }
}
