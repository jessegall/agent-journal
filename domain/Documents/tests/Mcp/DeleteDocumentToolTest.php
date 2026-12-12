<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsStore;
use Domain\Documents\Mcp\Tools\DeleteDocumentTool;
use Domain\Documents\Resources\DocumentResource;

#[Tests(DeleteDocumentTool::class)]
final class DeleteDocumentToolTest extends EngineTestCase
{
    public function test_the_document_goes(): void
    {
        $document = $this->document();

        JournalServer::tool(DeleteDocumentTool::class, ['document' => $document->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
    }

    private function document(): DocumentResource
    {
        $this->actor();

        return $this->domain(DocumentsStore::class)->create(CreateDocumentData::from([
            'title' => 'Domain blueprint',
            'abstract' => 'How every domain is built.',
            'body' => '# Domain blueprint',
        ]));
    }
}
