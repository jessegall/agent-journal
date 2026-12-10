<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Events\DocumentDeleted;
use Domain\Documents\Resources\DocumentResource;

#[Tests(DeleteDocumentCommand::class)]
final class DeleteDocumentTest extends EngineTestCase
{
    public function test_the_document_goes(): void
    {
        $document = $this->document();
        $this->recordEvents();

        $this->dispatch(new DeleteDocumentCommand($this->actor()->getKey(), $document->id));

        $this->assertDatabaseCount('documents', 0);
        $this->assertRaised(DocumentDeleted::class);
    }

    private function document(): DocumentResource
    {
        return $this->domain(DocumentsDomain::class)->create($this->actor(), new CreateDocumentData('Domain blueprint', 'How every domain is built.', '# Domain blueprint'));
    }
}
