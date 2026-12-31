<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\TestExtension\Http\Pages\NotesDocumentPage;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A page of an extension reads a document beside its own list.
 */
#[TestSubject(NotesDocumentPage::class)]
final class NotesDocumentPageTest extends EngineTestCase
{
    public function test_the_document_of_the_address_reads_in_the_open_panel(): void
    {
        $this->actor();
        $data = CreateDocumentData::new(title: 'Opening hours', body: '## Days');
        $document = $this->dispatch(new CreateDocumentCommand($data));

        $this->get(route('test-notes.documents.show', $document->id))
            ->assertInertia(static fn (AssertableInertia $page) => $page
                ->component('test-notes/Documents')
                ->where('panel.openKey', 'document')
                ->where('panel.hasCustomHeader', true)
                ->where('panel.closeHref', route('test-notes.documents'))
                ->where('record.title', 'Opening hours')
                ->where('record.outline.entries.0.text', 'Days')
                ->where('documentHref', route('documents.show', $document->id))
                ->etc());
    }

    public function test_a_document_the_viewer_may_not_read_is_not_found(): void
    {
        $this->actor();
        $draft = $this->dispatch(new DraftDocumentCommand());
        $this->actor();

        $this->assertThrows(
            fn () => $this->get(route('test-notes.documents.show', $draft->id)),
            NotFoundHttpException::class,
        );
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
