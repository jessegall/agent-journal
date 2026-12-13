<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\RecordCards\RecordCardReader;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\DocumentCardData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\DocumentsApi;
use Domain\Documents\Http\DocumentCard;
use Domain\Documents\Models\Document;

#[Tests(DocumentCard::class)]
final class DocumentCardTest extends EngineTestCase
{
    public function test_a_document_shows_its_title_and_the_number_of_its_newest_revision(): void
    {
        $this->actor();

        $document = $this->domain(DocumentsApi::class)->create(CreateDocumentData::from([
            'title' => 'Blueprint',
            'abstract' => 'How every domain is built.',
            'body' => '# Blueprint',
        ]));

        $this->domain(DocumentsApi::class)->update($document->id, UpdateDocumentData::from(['body' => '# Blueprint, again']));

        $reference = RecordReference::to(Document::class, $document->id);
        $card = $this->domain(RecordCardReader::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(DocumentCardData::class, $card);
        $this->assertSame('Blueprint', $card->title);
        $this->assertSame(__('documents.card.from_document.revision', ['number' => 2]), $card->badge->label);
    }
}
