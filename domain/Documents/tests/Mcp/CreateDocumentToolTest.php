<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;

#[ToolTest(CreateDocumentTool::class)]
final class CreateDocumentToolTest extends EngineTestCase
{
    private const string SAMPLE_DOMAIN_BLUEPRINT = 'Domain blueprint';

    public function test_a_document_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateDocumentTool::class, [
            'title' => self::SAMPLE_DOMAIN_BLUEPRINT,
            'abstract' => 'How every domain is built.',
            'body' => '# Domain blueprint',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('documents', ['title' => self::SAMPLE_DOMAIN_BLUEPRINT]);
    }
}
