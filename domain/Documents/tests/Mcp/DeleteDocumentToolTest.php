<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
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
