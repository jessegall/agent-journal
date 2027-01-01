<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Models;

use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Document::class)]
final class DocumentShareTest extends EngineTestCase
{
    use SeedsDocuments;

    public function test_a_published_document_is_shared_with_its_title_abstract_and_text_alone(): void
    {
        $this->actor();

        $page = Document::query()->findOrFail($this->document()->id)->sharedPage()->get();

        $this->assertSame('Plan', $page->title);
        $this->assertSame('What we do next.', $page->summary->get());
        $this->assertSame(self::FIRST_BODY, $page->body->get());
    }

    public function test_a_draft_is_not_shared(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $this->assertTrue(Document::query()->findOrFail($draft->id)->sharedPage()->isEmpty());
    }

    public function test_a_report_is_not_shared(): void
    {
        $this->actor();

        $document = Document::query()->findOrFail($this->document()->id);

        $document->type = DocumentType::Report;

        $this->assertTrue($document->sharedPage()->isEmpty());
    }
}
