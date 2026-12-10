<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands\Records;

use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Records\Dtos\RecordPair;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Models\Link;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\Report;
use Domain\Documents\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A record the actor may change is linked to one they may read, and so is a record the same action just made, such
 * as a published report that is never changed; linking the same pair again keeps one link, a report made by an earlier
 * action is no source, and a record the actor may not read is refused.
 */
#[TestsCommand(LinkRecordsCommand::class)]
final class LinkRecordsTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'links',
        'reports',
        'document_revisions',
        'documents',
        'number_groups',
    ];

    public function test_a_report_the_action_just_made_is_linked_to_its_subject(): void
    {
        $this->journal->owner();
        $localId = TestProjectFactory::local()->id;
        $document = $this->journal->run(
            new CreateDocumentCommand('Design', 'What we build', "Text\n", $localId),
        )->get();
        $target = new RecordIdentity(Document::linkType(), $document->id);

        $report = $this->journal->run(
            new CreateReportCommand(
                title: 'Check',
                abstract: 'What we found',
                body: "All good\n",
                projectId: $localId,
                relatedRecords: [$target],
            ),
        )->get();

        $this->assertTrue(Link::query()->withSourceKey(Report::linkType(), $report->id)->exists());
    }

    public function test_a_report_a_previous_action_made_is_no_source(): void
    {
        $this->journal->owner();
        $localId = TestProjectFactory::local()->id;
        $document = $this->journal->run(
            new CreateDocumentCommand('Design', 'What we build', "Text\n", $localId),
        )->get();
        $report = $this->journal->run(
            new CreateReportCommand(title: 'Check', abstract: 'What we found', body: "All good\n", projectId: $localId),
        )->get();
        $source = new RecordIdentity(Report::linkType(), $report->id);
        $target = new RecordIdentity(Document::linkType(), $document->id);

        $this->assertThrows(
            fn () => $this->journal->run(new LinkRecordsCommand(new RecordPair($source, $target))),
            RecordUnavailable::class,
        );
    }

    public function test_a_pair_is_linked_once_and_an_unreadable_target_is_refused(): void
    {
        $this->journal->owner();
        $localId = TestProjectFactory::local()->id;
        $design = $this->journal->run(new CreateDocumentCommand('Design', 'What we build', "Text\n", $localId))->get();
        $notes = $this->journal->run(new CreateDocumentCommand('Notes', 'What we noted', "Text\n", $localId))->get();
        $source = new RecordIdentity(Document::linkType(), $design->id);
        $target = new RecordIdentity(Document::linkType(), $notes->id);
        $missing = new RecordIdentity(Document::linkType(), strtolower((string) Str::ulid()));

        $this->journal->run(new LinkRecordsCommand(new RecordPair($source, $target)));
        $this->journal->run(new LinkRecordsCommand(new RecordPair($source, $target)));

        $this->assertSame(1, Link::query()->withSourceKey(Document::linkType(), $design->id)->count());
        $this->assertThrows(
            fn () => $this->journal->run(new LinkRecordsCommand(new RecordPair($source, $missing))),
            RecordUnavailable::class,
        );
    }
}
