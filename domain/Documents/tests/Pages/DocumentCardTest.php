<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\DocumentCardData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Http\DocumentCard;
use Domain\Documents\Models\Document;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DocumentCard::class)]
final class DocumentCardTest extends EngineTestCase
{
    public function test_a_document_shows_its_title_and_the_number_of_its_newest_revision(): void
    {
        $this->actor();

        $document = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    title: 'Blueprint',
                    abstract: 'How every domain is built.',
                    body: '# Blueprint',
                ),
            ),
        );

        $this->travel(1)->hours();

        $this->dispatch(new UpdateDocumentCommand($document->id, UpdateDocumentData::new(body: '# Blueprint, again')));

        $reference = RecordReference::to(Document::class, $document->id);
        $card = $this->domain(RecordCardRegistry::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(DocumentCardData::class, $card);
        $this->assertSame('Blueprint', $card->title);
        $this->assertSame(__('documents.card.from_document.revision', ['number' => 2]), $card->badge->label);
        $this->assertSame('How every domain is built.', $card->start);
    }

    public function test_a_document_without_an_abstract_shows_the_start_of_its_text(): void
    {
        $this->actor();

        $body = "# Blueprint\n\n".str_repeat('Every domain has a root. ', 400);
        $data = CreateDocumentData::new(title: 'Blueprint', body: $body);
        $reference = RecordReference::to(Document::class, $this->dispatch(new CreateDocumentCommand($data))->id);
        $card = $this->domain(RecordCardRegistry::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(DocumentCardData::class, $card);
        $this->assertStringStartsWith('Blueprint', $card->start);
        $this->assertStringContainsString('Every domain has a root.', $card->start);
        $this->assertStringEndsWith('...', $card->start);
    }
}
