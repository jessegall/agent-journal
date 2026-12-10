<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;

#[Tests(CreateDocumentTool::class)]
final class CreateDocumentToolTest extends EngineTestCase
{
    public function test_a_document_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateDocumentTool::class, ['title' => 'Domain blueprint', 'abstract' => 'How every domain is built.', 'body' => '# Domain blueprint'])->assertHasNoErrors();

        $this->assertDatabaseHas('documents', ['title' => 'Domain blueprint']);
    }
}
