<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsApi;
use Domain\Documents\Mcp\Tools\IndexDocumentsTool;

#[ToolTest(IndexDocumentsTool::class)]
final class IndexDocumentsToolTest extends EngineTestCase
{
    public function test_the_documents_come_a_page_at_a_time_newest_first_and_a_filter_narrows_them(): void
    {
        $this->actor();

        foreach ([
            'Notes',
            'Minutes',
        ] as $title) {
            $this->domain(DocumentsApi::class)->create(CreateDocumentData::from([
                'title' => $title,
                'abstract' => 'Notes.',
                'body' => 'Text.',
            ]));
        }

        JournalServer::tool(IndexDocumentsTool::class, ['page_size' => 1])
            ->assertSee(['"title":"Minutes"', '"total":2'])
            ->assertDontSee('"title":"Notes"');

        JournalServer::tool(IndexDocumentsTool::class, ['filter' => 'settled'])->assertSee('"total":0');
        JournalServer::tool(IndexDocumentsTool::class, ['filter' => 'open'])->assertSee('"total":2');
    }
}
