<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Models\Link;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Contracts\Documents\DocumentSource;
use Domain\Documents\Contracts\Reports\ReportSource;
use Domain\Documents\Data\DocumentListSelection;
use Domain\Documents\Exceptions\DraftMarkdownInvalid;
use Domain\Documents\Exceptions\ReportMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\Report;
use Domain\Documents\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A report is filed under its own numbers, and a document number never selects it; it is linked once to each record it
 * is about, and a record its author may not read leaves no report.
 */
#[TestsCommand(CreateReportCommand::class)]
final class CreateReportTest extends TestCase
{
    use CommitsHookRecords;

    private const string FIRST_REPORT = 'report 1';

    private const string GOOD_REPORT = "All good\n";

    /**
     * The bus commits these commands for real, so these tables are emptied around each test.
     */
    private const array TABLES = [
        'links',
        'reports',
        'document_revisions',
        'documents',
        'number_groups',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_report_is_filed_and_a_document_number_never_selects_it(): void
    {
        $this->bus()->run(
            new CreateDocumentCommand('Design', 'What we build', "Text\n", TestProjectFactory::local()->id),
        );

        $report = $this->bus()->run(new CreateReportCommand(
            title: 'Check',
            abstract: 'What we found',
            body: self::GOOD_REPORT,
            projectId: TestProjectFactory::local()->id,
        ))->get();

        $this->assertSame(self::FIRST_REPORT, $report->label());
        $this->assertSame(self::GOOD_REPORT, $this->app->make(ReportSource::class)->show(1)->body);
        $this->assertCount(1, $this->app->make(DocumentSource::class)->list(new DocumentListSelection())->records);
        $this->expectException(ReportMissing::class);
        $this->app->make(ReportSource::class)->show(2);
    }

    public function test_a_related_record_named_twice_is_linked_once(): void
    {
        $localId = TestProjectFactory::local()->id;
        $document = $this->bus()->run(new CreateDocumentCommand('Design', 'What we build', "Text\n", $localId))->get();
        $target = new RecordIdentity(Document::linkType(), $document->id);

        $report = $this->bus()->run(new CreateReportCommand(
            title: 'Check',
            abstract: 'What we found',
            body: self::GOOD_REPORT,
            projectId: TestProjectFactory::local()->id,
            relatedRecords: [$target, $target],
        ))->get();

        $source = Report::query()->findOrFail($report->id);
        $this->assertSame(1, Link::query()->where('source_id', $source->id)->count());
    }

    public function test_a_related_record_the_author_cannot_read_leaves_no_report(): void
    {
        $missing = new RecordIdentity(Document::linkType(), strtolower((string) Str::ulid()));

        $this->assertThrows(fn () => $this->bus()->run(new CreateReportCommand(
            title: 'Check',
            abstract: 'What we found',
            body: self::GOOD_REPORT,
            projectId: TestProjectFactory::local()->id,
            relatedRecords: [$missing],
        )), RecordUnavailable::class);

        $this->assertSame(0, Report::query()->count());
    }

    public function test_markdown_that_cannot_be_published_is_refused(): void
    {
        $this->assertThrows(
            fn () => $this->bus()->run(
                new CreateReportCommand(title: 'Check', abstract: 'What we found', body: "## Found\n", projectId: TestProjectFactory::local()->id),
            ),
            DraftMarkdownInvalid::class,
        );
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }
}
