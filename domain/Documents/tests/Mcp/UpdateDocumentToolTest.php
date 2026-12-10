<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Mcp\Tools\UpdateDocumentTool;
use Domain\Documents\Resources\DocumentResource;

#[Tests(UpdateDocumentTool::class)]
final class UpdateDocumentToolTest extends EngineTestCase
{
    public function test_the_document_changes(): void
    {
        $document = $this->document();

        JournalServer::tool(UpdateDocumentTool::class, ['document' => $document->id, 'body' => '# Domain blueprint, revised'])->assertHasNoErrors();

        $this->assertDatabaseHas('documents', ['id' => $document->id, 'body' => '# Domain blueprint, revised']);
    }

    private function document(): DocumentResource
    {
        return $this->domain(DocumentsDomain::class)->create($this->actor(), new CreateDocumentData('Domain blueprint', 'How every domain is built.', '# Domain blueprint'));
    }
}
