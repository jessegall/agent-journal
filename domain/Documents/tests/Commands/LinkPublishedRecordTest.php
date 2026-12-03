<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Models\Link;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Commands\LinkPublishedRecord\LinkPublishedRecordCommand;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\Report;
use Domain\Documents\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestProjects;

/**
 * A just published report is linked to a record its author may read, even though a report is never changed; linking
 * the same pair again keeps one link, and a record the author may not read is refused.
 */
#[TestsCommand(LinkPublishedRecordCommand::class)]
final class LinkPublishedRecordTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [
        'links',
        'reports',
        'document_revisions',
        'documents',
        'number_groups',
    ];

    public function test_the_report_is_linked_once_and_an_unreadable_target_is_refused(): void
    {
        $this->journal->owner();
        $localId = TestProjects::local()->id;
        $document = $this->bus()->run(new CreateDocumentCommand('Design', 'What we build', "Text\n", $localId));
        $report = $this->bus()->run(new CreateReportCommand('Check', 'What we found', "All good\n", $localId));
        $source = new RecordIdentity(Report::linkType(), $report->id);
        $target = new RecordIdentity(Document::linkType(), $document->id);
        $missing = new RecordIdentity(Document::linkType(), strtolower((string) Str::ulid()));

        $this->bus()->run(new LinkPublishedRecordCommand($source, $target));
        $this->bus()->run(new LinkPublishedRecordCommand($source, $target));

        $this->assertSame(1, Link::query()->where('source_id', $report->id)->count());
        $this->assertThrows(
            fn () => $this->bus()->run(new LinkPublishedRecordCommand($source, $missing)),
            RecordUnavailable::class,
        );
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }
}
