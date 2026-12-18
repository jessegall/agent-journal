<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Documents\DocumentsApi;
use Domain\Documents\Mcp\Tools\DeleteDocumentTool;
use Domain\Documents\Resources\DocumentResource;

#[ToolTest(DeleteDocumentTool::class)]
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

        return $this->domain(DocumentsApi::class)->create(
            title: 'Domain blueprint',
            abstract: new Some('How every domain is built.'),
            body: new Some('# Domain blueprint'),
        );
    }
}
