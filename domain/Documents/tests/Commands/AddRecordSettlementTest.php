<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use Domain\Documents\Commands\AddRecordSettlement\AddRecordSettlementCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\Report;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The settlement of a document or a report is kept beside it, with who settled it, why and at which revision.
 */
#[TestsCommand(AddRecordSettlementCommand::class)]
final class AddRecordSettlementTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_document_keeps_who_settled_it_why_and_at_which_revision(): void
    {
        $projectId = TestProjectFactory::local()->id;
        $created = $this->journal->asOwner(new CreateDocumentCommand('Design', 'What we build', "Text\n", $projectId))->get();

        $this->journal->asOwner(new AddRecordSettlementCommand($created->id, Document::linkType(), 'Shipped.', 1));

        $settlement = Document::query()->findOrFail($created->id)->lastSettlement;
        $this->assertSame('Shipped.', $settlement?->reason);
        $this->assertSame(1, $settlement->revision_number);
        $this->assertSame($this->journal->ownerUser()->id, $settlement->actor_id);
    }

    public function test_a_report_keeps_its_settlement_without_a_revision(): void
    {
        $report = new CreateReportCommand(TestProjectFactory::local()->id, 'Check', 'What we found', "Found it.\n");
        $created = $this->journal->asOwner($report)->get();

        $this->journal->asOwner(new AddRecordSettlementCommand($created->id, Report::linkType(), 'Read.'));

        $settlement = Report::query()->findOrFail($created->id)->lastSettlement;
        $this->assertSame('Read.', $settlement?->reason);
        $this->assertNull($settlement->revision_number);
    }
}
