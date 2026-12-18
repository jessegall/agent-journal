<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\DocumentsApi;
use Domain\Documents\Events\DocumentDeleted;
use Domain\Documents\Resources\DocumentResource;

#[CommandTest(DeleteDocumentCommand::class)]
final class DeleteDocumentTest extends EngineTestCase
{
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

        return $this->domain(DocumentsApi::class)->create(
            title: 'Domain blueprint',
            abstract: new Some('How every domain is built.'),
            body: new Some('# Domain blueprint'),
        );
    }
}
