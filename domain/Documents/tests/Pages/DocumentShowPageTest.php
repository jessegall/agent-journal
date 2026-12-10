<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsStore;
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
            ->component('documents/Index')
            ->where('selectedKey', $document->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.title', "Document {$document->number}")
            ->where('reader.subtitle', 'Domain blueprint')
            ->where('reader.body', '# Domain blueprint'));
    }

    public function test_an_unknown_document_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/documents/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function document(): DocumentResource
    {
        return $this->domain(DocumentsStore::class)->create($this->actor(), new CreateDocumentData('Domain blueprint', 'How every domain is built.', '# Domain blueprint'));
    }
}
