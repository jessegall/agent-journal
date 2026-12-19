<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Documents\DocumentsApi;
use Domain\Documents\Mcp\Tools\UpdateDocumentTool;
use Domain\Documents\Resources\DocumentResource;

#[ToolTest(UpdateDocumentTool::class)]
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

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED,
        ]);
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
