<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Mcp\Tools\HandInReportTool;
use Domain\Documents\Models\Document;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HandInReportTool::class)]
final class HandInReportToolTest extends EngineTestCase
{
    public function test_an_agent_hands_in_its_report(): void
    {
        $this->actor();

        JournalServer::tool(HandInReportTool::class, [
            'title' => 'What a hook costs',
            'abstract' => 'Two queries can go.',
            'body' => '# What a hook costs',
            'type' => 'report',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('documents', ['title' => 'What a hook costs', 'type' => DocumentType::Report]);
    }

    public function test_a_report_without_a_summary_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(HandInReportTool::class, ['title' => 'What a hook costs'])->assertHasErrors();

        $this->assertSame(0, Document::query()->count());
    }
}
