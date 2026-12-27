<?php

declare(strict_types=1);

namespace Tests\Tasks;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use Domain\Comments\Data\TextCommentsData;
use Domain\Comments\Http\CommentsReaderExtension;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Models\Document;
use Domain\Tasks\Data\TextTaskOfferData;
use Domain\Tasks\Http\Extensions\TextTaskOffer;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesOutDomains;

#[TestSubject(TextTaskOffer::class)]
final class TaskOfDocumentTextTest extends EngineTestCase
{
    use LeavesOutDomains;
    use SeedsInbox;

    public function test_the_text_of_a_document_offers_a_task_that_names_the_document(): void
    {
        $this->actor();

        $data = CreateDocumentData::new(title: 'Notes', abstract: 'Short.', body: 'Copy the files first.');
        $document = $this->dispatch(new CreateDocumentCommand($data));

        $record = RecordReference::to(Document::class, $document->id);
        $reader = $this->app->make(CommentsReaderExtension::class)->addTo(RecordReaderData::titled('Notes'), $record);

        $this->assertInstanceOf(TextCommentsData::class, $reader->textPart);
        $this->assertEquals([TextTaskOfferData::onRecord($record)], $reader->textPart->offers);

        $this->get(route('documents.show', $document->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('wordsOffers.0.component.path', 'components/words/TextTaskOffer')
            ->where('wordsOffers.0.record', "document:{$document->id}"));
    }
}
