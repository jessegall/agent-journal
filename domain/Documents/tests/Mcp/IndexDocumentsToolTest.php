<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Mcp\Tools\IndexDocumentsTool;
use Domain\Documents\Models\Document;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexDocumentsTool::class)]
final class IndexDocumentsToolTest extends EngineTestCase
{
    public function test_the_documents_come_a_page_at_a_time_newest_first_and_a_filter_narrows_them(): void
    {
        $user = $this->actor();

        foreach (['Notes', 'Minutes'] as $title) {
            $this->dispatch(
                new CreateDocumentCommand(CreateDocumentData::new(title: $title, abstract: 'Notes.', body: 'Text.')),
            );
        }

        $report = HandInReportData::new('What a hook costs', 'Two queries can go.', 'All of it.');

        $this->dispatch(new HandInReportCommand($report));

        JournalServer::tool(IndexDocumentsTool::class, ['page_size' => 1])
            ->assertSee(['"title":"Minutes"', '"abstract":"Notes."', "\"owner\":\"{$user->name()}\"", '"total":2'])
            ->assertDontSee('"title":"Notes"');

        JournalServer::tool(IndexDocumentsTool::class, ['filter' => 'settled'])->assertSee('"total":0');
        JournalServer::tool(IndexDocumentsTool::class, ['filter' => 'open'])->assertSee('"total":2');
        JournalServer::tool(IndexDocumentsTool::class, ['filter' => 'reports'])
            ->assertSee(['"title":"What a hook costs"', '"total":1']);

        $number = Document::query()->forType(DocumentType::Report)->sole()->number;

        JournalServer::tool(IndexDocumentsTool::class, ['number' => $number])->assertSee('"title":"What a hook costs"');
    }
}
