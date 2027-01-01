<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\TestExtension\Http\Pages\NotesDocumentsPage;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A page of an extension lists the documents its viewer may read.
 */
#[TestSubject(NotesDocumentsPage::class)]
final class NotesDocumentsPageTest extends EngineTestCase
{
    public function test_it_lists_the_documents_and_keeps_the_panel_closed(): void
    {
        $this->actor();
        $this->dispatch(new DraftDocumentCommand());
        $this->actor();

        $written = $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new(title: 'Opening hours')));

        $this->get(route('test-notes.documents'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('test-notes/Documents')
            ->has('results', 1)
            ->where('results.0.title', 'Opening hours')
            ->where('results.0.href', route('test-notes.documents.show', $written->id))
            ->missing('panel.openKey')
            ->etc());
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
