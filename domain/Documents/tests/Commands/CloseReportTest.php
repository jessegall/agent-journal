<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Access\Exceptions\ActorNotAllowed;
use App\Bus\Contracts\CommandBus;
use App\Records\Models\Link;
use App\Resolvers\Records\TypedLinkResolver;
use App\Support\Data\RecordIdentity;
use Domain\Comments\Models\Comment;
use Domain\Documents\Commands\AppendUpload\AppendUploadCommand;
use Domain\Documents\Commands\BeginUpload\BeginUploadCommand;
use Domain\Documents\Commands\CloseReport\CloseReportCommand;
use Domain\Documents\Commands\CommentOnReport\CommentOnReportCommand;
use Domain\Documents\Commands\CommitUpload\CommitUploadCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Contracts\Reports\ReportSource;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\Report;
use Domain\Documents\Tests\TestCase;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestId;
use Tests\Support\TestProjectFactory;

/**
 * An agent closes only the reports it created.
 */
#[TestsCommand(CloseReportCommand::class)]
final class CloseReportTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * The bus commits these commands for real, so these tables are emptied around each test.
     */
    private const array TABLES = [
        'record_settlements',
        'comments',
        'document_closes',
        'document_drafts',
        'reports',
        'document_revisions',
        'documents',
        'number_groups',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'shell_receipts',
        'links',
        'text_uploads',
        'text_upload_chunks',
        'plans',
    ];

    private const string SETTLEMENT_REASON = 'The findings were addressed.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->actAsUserId(TestId::of(1));

        $this->bus()->run(new CreateDocumentCommand('Design', 'What we build', <<<'TEXT'
        # Goal
        Ship it.

        TEXT, TestProjectFactory::local()->id));
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }

    public function test_an_agent_settles_only_the_reports_it_created(): void
    {
        $this->journal->actAsAgentIds($this->journal->localAgentId('Nine'), TestId::of(90));
        $this->bus()->run(
            new CreateReportCommand(title: 'Check', abstract: 'What we found', body: "All good\n", projectId: TestProjectFactory::local()->id),
        );
        $this->bus()->run(new CloseReportCommand('1', 'Checked.'));
        $this->assertSame(AttentionStatus::Settled, Report::query()->sole()->attention);

        $this->journal->actAsUserId(TestId::of(1));
        $this->bus()->run(
            new CreateReportCommand(title: 'Other', abstract: 'By a user', body: "Text\n", projectId: TestProjectFactory::local()->id),
        );
        $this->journal->actAsAgentIds($this->journal->localAgentId('Eight'), TestId::of(80));
        $this->expectException(ActorNotAllowed::class);

        $this->bus()->run(new CloseReportCommand('2', 'Not mine.'));
    }

    public function test_a_reviewer_closes_its_linked_and_commented_report_without_changing_the_results(): void
    {
        $writer = $this->journal->signedStart('Writer', 'writing-subagent');
        $writer->startRequest($this->app);
        $bus = $this->app->make(CommandBus::class);

        $source = $bus->run(new CreateDocumentCommand(
            'Source',
            'Design under review.',
            'Published design.',
            TestProjectFactory::local()->id,
        ))->get();

        $reviewer = $this->journal->signedStart('Reader', 'read-only-subagent');
        $reviewer->startRequest($this->app);
        $results = str_pad('', 300 * 1024, 'Finding and evidence. ');

        $bytes = strlen($results);
        $digest = hash('sha256', $results);
        $upload = $bus->run(
            new BeginUploadCommand(
                type: UploadType::ReportBody,
                bytes: $bytes,
                digest: $digest,
                projectId: TestProjectFactory::local()->id,
            ),
        )->get()->id;

        foreach (str_split($results, AppendUploadCommand::CHUNK_BYTE_LIMIT) as $index => $piece) {
            $bus->run(new AppendUploadCommand($upload, $index, $piece, hash('sha256', $piece)));
        }

        $bus->run(new CommitUploadCommand($upload));

        $filed = $this->journal->runAsStart($reviewer, new CreateReportCommand(
            title: 'Review',
            abstract: 'Evidence and observations.',
            body: null,
            projectId: TestProjectFactory::local()->id,
            relatedRecords: [new RecordIdentity(Document::linkType(), $source->id)],
            uploadId: $upload,
        ))->get();

        $id = $filed->id;

        $comment = new CommentOnReportCommand((string) $filed->number, 'Clarification on the first finding.');
        $this->journal->actAsAgentIds($reviewer->agent->id, $reviewer->session->id)->run($comment);
        $this->assertSame($comment->body, Comment::query()->sole()->body);

        $this->journal->runAsStart($reviewer, new CloseReportCommand((string) $filed->number, self::SETTLEMENT_REASON));

        $report = Report::query()->findOrFail($id);
        $this->assertSame($results, $report->body);
        $this->assertSame(AttentionStatus::Settled, $report->attention);
        $this->assertSame($reviewer->agent->id, $report->creator_id);
        $this->assertSame([$source->id], $this->linkedIds($report, 'documents.document'));
        $this->assertSame([$reviewer->session->id], $this->linkedIds($report, 'core.agents.agent-session'));

        $reviewer->startRequest($this->app);
        $inspection = $this->app->make(ReportSource::class)->inspect($report->number);
        $this->assertSame(self::SETTLEMENT_REASON, $inspection->settlements[0]->reason);
        $this->assertDatabaseCount('plans', 0);
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }

    /**
     * @return list<string>
     */
    private function linkedIds(Report $report, string $type): array
    {
        $links = TypedLinkResolver::from($report, $type)->resolve();

        return array_values($links->map(fn (Link $link) => $link->otherSideFrom($report)[1])->all());
    }
}
