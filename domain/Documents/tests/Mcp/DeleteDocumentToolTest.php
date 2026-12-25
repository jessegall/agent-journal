<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Mcp\Tools\DeleteDocumentTool;
use Domain\Documents\Resources\DocumentResource;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(DeleteDocumentTool::class)]
final class DeleteDocumentToolTest extends EngineTestCase
{
    use AssertsRecordOwners;

    public function test_the_document_goes(): void
    {
        $document = $this->document();

        JournalServer::tool(DeleteDocumentTool::class, ['document' => $document->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
    }

    public function test_an_agent_deletes_none_of_another(): void
    {
        $this->assertRefusesStrangers(
            DeleteDocumentTool::class,
            fn (): array => ['document' => $this->newDocument()->id],
        );
    }

    private function document(): DocumentResource
    {
        $this->actor();

        return $this->newDocument();
    }

    /**
     * A new document of who acts now.
     */
    private function newDocument(): DocumentResource
    {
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
