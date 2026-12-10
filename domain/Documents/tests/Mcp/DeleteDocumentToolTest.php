<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsDomain;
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
        return $this->domain(DocumentsDomain::class)->create($this->actor(), new CreateDocumentData('Domain blueprint', 'How every domain is built.', '# Domain blueprint'));
    }
}
