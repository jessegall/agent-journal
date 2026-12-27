<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateDocumentTool::class)]
final class CreateDocumentToolTest extends EngineTestCase
{
    private const string TITLE = 'Domain blueprint';

    public function test_a_document_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateDocumentTool::class, [
            'title' => self::TITLE,
            'abstract' => 'How every domain is built.',
            'body' => '# Domain blueprint',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('documents', ['title' => self::TITLE]);
    }
}
