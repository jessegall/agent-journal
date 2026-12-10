<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandBus;
use Domain\Documents\Commands\CloseDocument\CloseDocumentCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Contracts\Documents\DocumentSource;
use Domain\Documents\Dtos\DetailsChange;
use Domain\Documents\Dtos\SectionEdit;
use Domain\Documents\Dtos\TextReplacement;
use Domain\Documents\Enums\CloseCause;
use Domain\Documents\Events\DocumentClosed;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\DocumentDraftSaved;
use Domain\Documents\Events\DocumentOpened;
use Domain\Documents\Events\DocumentPublished;
use Domain\Documents\Events\RecordSettled;
use Domain\Documents\Events\ReportFiled;
use Domain\Documents\Models\DocumentClose;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Tests\TestCase;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A close turns a draft's saves into exactly one next revision; an unchanged draft adds none, and a repeated close
 * returns the first outcome.
 */
#[TestsCommand(CloseDocumentCommand::class)]
final class CloseDocumentTest extends TestCase
{
    use CommitsHookRecords;

    private const string RISKS_TEXT = <<<'TEXT'
        ## Risks
        Late.

        TEXT;

    private const string STEPS_TEXT = <<<'TEXT'
        ## Steps
        One.

        TEXT;

    /**
     * The bus commits these commands for real, so these tables are emptied around each test.
     */
    private const array TABLES = [
        'document_closes',
        'document_drafts',
        'reports',
        'document_revisions',
        'documents',
        'number_groups',
        'record_settlements',
        'comments',
    ];

    private const string BODY = <<<'TEXT'
    # Goal
    Ship it.

    ## Steps
    One.

    ## Risks
    None.

    TEXT;

    /**
     * Each fact received, as its class name and the version or revision it carries.
     *
     * @var list<list<int|string>>
     */
    private array $facts = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->actAsUserId(TestId::of(1));
        $this->bus()->run(
            new CreateDocumentCommand('Design', 'What we build', self::BODY, TestProjectFactory::local()->id),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }

    public function test_two_saves_close_into_exactly_one_next_revision(): void
    {
        $draft = $this->bus()->run(new OpenDocumentCommand('1'))->get();

        $draft = $this->bus()->run(
            new EditDocumentCommand($draft->target(), new SectionEdit('3', self::RISKS_TEXT)),
        )->get();

        $draft = $this->bus()->run(
            new EditDocumentCommand($draft->target(), new DetailsChange('Design', 'What we build next')),
        )->get();
        $closed = $this->bus()->run(new CloseDocumentCommand($draft->target()))->get();

        $this->assertSame(3, $draft->version);

        $this->assertSame([2, true], [$closed->revisionNumber, $closed->isPublished]);

        $this->assertStringContainsString(self::RISKS_TEXT, $this->documents()->show(1)->body);

        $this->assertStringContainsString(self::STEPS_TEXT, $this->documents()->show(1)->body);

        $this->assertSame(self::BODY, $this->documents()->revision(1, 1)->body);
        $this->assertTrue($this->documents()->revision(1, 1)->isHistorical);
        $this->assertCount(2, $this->documents()->revisions(1, 1));
        $documentDraft = DocumentDraft::query()->count();
        $this->assertSame(0, $documentDraft);
    }

    public function test_an_unchanged_draft_adds_no_revision_and_a_repeated_close_returns_the_first_outcome(): void
    {
        $draft = $this->bus()->run(new OpenDocumentCommand('1'))->get();
        $draft = $this->bus()->run(
            new EditDocumentCommand($draft->target(), new TextReplacement('One.', 'Two.')),
        )->get();
        $draft = $this->bus()->run(
            new EditDocumentCommand($draft->target(), new TextReplacement('Two.', 'One.')),
        )->get();
        $first = $this->bus()->run(new CloseDocumentCommand($draft->target()))->get();
        $repeated = $this->bus()->run(new CloseDocumentCommand($draft->target()))->get();

        $this->assertSame([1, false], [$first->revisionNumber, $first->isPublished]);

        $this->assertEquals($first, $repeated);
        $documentClose = DocumentClose::query()->count();
        $this->assertSame(1, $documentClose);
        $this->assertSame('1', $this->documents()->show(1)->revision);
    }

    public function test_creating_editing_and_closing_a_document_raise_each_fact_once_in_order(): void
    {
        $events = $this->app->make(Dispatcher::class);

        $plain = [
            DocumentCreated::class,
            DocumentOpened::class,
            ReportFiled::class,
            RecordSettled::class,
        ];

        $events->listen($plain, fn (object $fact) => $this->facts[] = [class_basename($fact)]);

        $events->listen(
            DocumentDraftSaved::class,
            fn (DocumentDraftSaved $saved) => $this->facts[] = ['DocumentDraftSaved', $saved->version],
        );

        $events->listen(
            DocumentClosed::class,
            fn (DocumentClosed $closed) => $this->facts[] = ['DocumentClosed', $closed->revisionNumber],
        );

        $events->listen(
            DocumentPublished::class,
            fn (DocumentPublished $published) => $this->facts[] = ['DocumentPublished', $published->revisionNumber],
        );

        $this->bus()->run(new CreateDocumentCommand(
            'Design',
            'What we build',
            "# Goal\nShip it.\n",
            TestProjectFactory::local()->id,
        ));

        $draft = $this->bus()->run(new OpenDocumentCommand('1'))->get();
        $draft = $this->bus()->run(
            new EditDocumentCommand($draft->target(), new TextReplacement('Ship it.', 'Ship it soon.')),
        )->get();
        $this->bus()->run(new CloseDocumentCommand($draft->target()));

        $this->assertSame([
            ['DocumentCreated'],
            ['DocumentOpened'],
            ['DocumentDraftSaved', 2],
            ['DocumentClosed', 2],
            ['DocumentPublished', 2],
        ], $this->facts);
    }

    public function test_an_unchanged_close_raises_no_publication(): void
    {
        $events = $this->app->make(Dispatcher::class);

        $plain = [
            DocumentCreated::class,
            DocumentOpened::class,
            ReportFiled::class,
            RecordSettled::class,
        ];

        $events->listen($plain, fn (object $fact) => $this->facts[] = [class_basename($fact)]);

        $events->listen(
            DocumentDraftSaved::class,
            fn (DocumentDraftSaved $saved) => $this->facts[] = ['DocumentDraftSaved', $saved->version],
        );

        $events->listen(
            DocumentClosed::class,
            fn (DocumentClosed $closed) => $this->facts[] = ['DocumentClosed', $closed->revisionNumber],
        );

        $events->listen(
            DocumentPublished::class,
            fn (DocumentPublished $published) => $this->facts[] = ['DocumentPublished', $published->revisionNumber],
        );

        $this->bus()->run(new CreateDocumentCommand(
            'Design',
            'What we build',
            "# Goal\nShip it.\n",
            TestProjectFactory::local()->id,
        ));

        $draft = $this->bus()->run(new OpenDocumentCommand('1'))->get();
        $this->facts = [];

        $this->bus()->run(new CloseDocumentCommand($draft->target()));

        $this->assertSame([['DocumentClosed', 1]], $this->facts);
    }

    public function test_an_ended_session_closes_a_changed_draft_into_a_revision_and_an_unchanged_one_into_none(): void
    {
        $this->bus()->run(new CreateDocumentCommand('Design', 'What we build', <<<'TEXT'
        # Goal
        Ship it.
        TEXT, TestProjectFactory::local()->id));

        $this->bus()->run(new CreateDocumentCommand('Notes', 'What we saw', "Text\n", TestProjectFactory::local()->id));
        $this->journal->owner();
        $designer = $this->startedWriter('Designer');
        $draft = $this->bus()->run(new OpenDocumentCommand('1'))->get();
        $this->bus()->run(new EditDocumentCommand($draft->target(), new TextReplacement('Ship it.', 'Shipped.')));
        $recorder = $this->startedWriter('Recorder');
        $this->bus()->run(new OpenDocumentCommand('2'));

        $this->journal->asOwner(new StopAgentCommand($designer->id));
        $this->journal->asOwner(new StopAgentCommand($recorder->id));

        $documentDraft = DocumentDraft::query()->count();
        $this->assertSame(0, $documentDraft);

        $this->assertSame(['2', '1'], [$this->documents()->show(1)->revision, $this->documents()->show(2)->revision]);

        $documentClose = DocumentClose::query()->orderBy('closed_at')->get();

        $actual = $documentClose->pluck('cause')->all();
        $this->assertSame(
            [CloseCause::Lifecycle, CloseCause::Lifecycle],
            $actual,
        );
    }

    private function documents(): DocumentSource
    {
        return $this->app->make(DocumentSource::class);
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }

    /**
     * A writing subagent started and acting in its session, as the agent that holds the drafts it opens.
     */
    private function startedWriter(string $name): Agent
    {
        $start = $this->journal->signedStart($name, 'writing-subagent');
        $writer = $this->journal->agentCalled($name);
        $this->journal->actAsAgentIds($writer->id, $start->session->id);

        return $writer;
    }
}
