<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsStore;
use Domain\Documents\Mcp\Tools\UpdateDocumentTool;
use Domain\Documents\Resources\DocumentResource;

#[Tests(UpdateDocumentTool::class)]
final class UpdateDocumentToolTest extends EngineTestCase
{
    private const string SAMPLE_DOMAIN_BLUEPRINT_REVISED = '# Domain blueprint, revised';

    public function test_the_document_changes(): void
    {
        $document = $this->document();

        JournalServer::tool(UpdateDocumentTool::class, [
            'document' => $document->id,
            'body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('documents', ['id' => $document->id, 'body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED]);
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
