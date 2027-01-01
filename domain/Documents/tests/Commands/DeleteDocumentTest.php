<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Events\DocumentDeleted;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(DeleteDocumentCommand::class)]
final class DeleteDocumentTest extends EngineTestCase
{
    use SeedsSharedLinks;

    public function test_the_public_link_of_the_document_ends_with_it_and_its_review_goes(): void
    {
        $document = $this->document();
        $seeded = $this->seededLink($document->id);
        $review = $this->seededCopy($document->id, ['approved_at' => null]);
        $other = $this->seededLink((string) Str::ulid(), ['key_digest' => str_repeat('1', 64)]);

        $this->dispatch(new DeleteDocumentCommand($document->id));

        $this->assertLinkEnded($seeded['link'], 'record_gone');
        $this->assertLinkOpen($other['link']);
        $this->assertDatabaseMissing('shared_copies', ['id' => $review]);
    }

    public function test_the_document_goes(): void
    {
        $document = $this->document();

        $this->recordEvents();

        $this->dispatch(new DeleteDocumentCommand($document->id));

        $this->assertDatabaseCount('documents', 0);
        $this->assertRaised(DocumentDeleted::class);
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
}
