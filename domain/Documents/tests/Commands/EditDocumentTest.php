<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Support\Exceptions\TextMatchInvalid;
use App\Support\Text\Exceptions\SectionMissing;
use Domain\Documents\Commands\AppendUpload\AppendUploadCommand;
use Domain\Documents\Commands\BeginUpload\BeginUploadCommand;
use Domain\Documents\Commands\CloseDocument\CloseDocumentCommand;
use Domain\Documents\Commands\CommitUpload\CommitUploadCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Contracts\Documents\DocumentSource;
use Domain\Documents\Contracts\Drafts\DraftSource;
use Domain\Documents\Dtos\BodyReplacement;
use Domain\Documents\Dtos\DetailsChange;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Dtos\SectionEdit;
use Domain\Documents\Dtos\TextReplacement;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Exceptions\DraftConflict;
use Domain\Documents\Exceptions\DraftDetailsInvalid;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Exceptions\DraftMarkdownInvalid;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Tests\TestCase;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * One edit of an open draft: a section from a sealed upload, the whole body, an exact piece of text, or the title and
 * abstract. A save on an old version, another editor, an edit with no open draft and an edit the text refuses name
 * their cause and change nothing.
 */
#[TestsCommand(EditDocumentCommand::class)]
final class EditDocumentTest extends TestCase
{
    use CommitsHookRecords;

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
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'shell_receipts',
        'links',
        'text_uploads',
        'text_upload_chunks',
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

    private const string SECOND_BODY = "# Goal\nShip it twice.\n";

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }

    public function test_a_designer_can_publish_a_section_from_a_sealed_upload(): void
    {
        $designer = $this->journal->signedStart('Test agent', 'writing-subagent');
        $designer->startRequest($this->app);
        $bus = $this->app->make(CommandBus::class);

        $created = $bus->run(new CreateDocumentCommand(
            'Design',
            'The next design.',
            "# Design\nOld text.\n",
            TestProjectFactory::local()->id,
        ))->get();

        $draft = $bus->run(new OpenDocumentCommand($created->id, 1))->get();
        $target = new DraftTarget($created->id, $draft->token, 1);
        $replacement = str_repeat('a', 1024 * 1024);

        $bytes = strlen($replacement);
        $digest = hash('sha256', $replacement);
        $id = $bus->run(new BeginUploadCommand(
            type: UploadType::EditReplacement,
            bytes: $bytes,
            digest: $digest,
            projectId: TestProjectFactory::local()->id,
        ))->get()->id;

        foreach (str_split($replacement, AppendUploadCommand::CHUNK_BYTE_LIMIT) as $index => $chunk) {
            $bus->run(new AppendUploadCommand($id, $index, $chunk, hash('sha256', $chunk)));
        }

        $bus->run(new CommitUploadCommand($id));

        $this->assertThrows(
            fn () => $bus->run(new EditDocumentCommand($target, new SectionEdit('Missing section', null, $id))),
            SectionMissing::class,
        );

        $bus->run(new EditDocumentCommand($target, new SectionEdit('1', null, $id)));
        $closed = $bus->run(new CloseDocumentCommand(new DraftTarget($created->id, $draft->token)))->get();
        $this->assertSame(2, $closed->revisionNumber);
        $published = $this->app->make(DocumentSource::class)->show($created->number);
        $this->assertSame($replacement, trim(substr($published->body, strlen("# Design\n"))));
    }

    public function test_another_editor_cannot_take_the_draft_and_bad_markdown_stays_unpublished(): void
    {
        $author = $this->journal->signedStart('Test agent 2');
        $other = $this->journal->signedStart('Test agent 3');
        $author->startRequest($this->app);
        $bus = $this->app->make(CommandBus::class);

        $created = $bus->run(new CreateDocumentCommand(
            'Design',
            'The next design.',
            "# Design\nOld text.\n",
            TestProjectFactory::local()->id,
        ))->get();

        $draft = $bus->run(new OpenDocumentCommand($created->id, 1))->get();

        $other->startRequest($this->app);
        $this->assertThrows(fn () => $bus->run(new OpenDocumentCommand($created->id, 1)), DraftHeld::class);

        $author->startRequest($this->app);
        $broken = "| A | B |\n| --- | --- |\n| one |";
        $bus->run(
            new EditDocumentCommand(
                new DraftTarget($created->id, $draft->token, 1),
                new SectionEdit('1', $broken),
            ),
        );

        $this->assertThrows(
            fn () => $bus->run(new CloseDocumentCommand(new DraftTarget($created->id, $draft->token))),
            DraftMarkdownInvalid::class,
            'line',
        );

        $this->assertSame('1', $this->app->make(DocumentSource::class)->show($created->number)->revision);
        $this->assertStringContainsString($broken, $this->app->make(DraftSource::class)->current(1)->body);
    }

    public function test_the_body_is_replaced_and_a_save_on_an_older_version_is_refused(): void
    {
        $this->journal->owner();

        $this->journal->run(new CreateDocumentCommand(
            'Design',
            'What we build',
            "# Goal\nShip it.\n",
            TestProjectFactory::local()->id,
        ));

        $opened = $this->journal->run(new OpenDocumentCommand('1'))->get();

        $this->journal->run(new EditDocumentCommand($opened->target(), new BodyReplacement(self::SECOND_BODY)));

        $this->assertThrows(
            fn () => $this->journal->run(
                new EditDocumentCommand($opened->target(), new BodyReplacement("# Goal\nStale.\n")),
            ),
            DraftConflict::class,
        );

        $this->assertStringContainsString(self::SECOND_BODY, DocumentDraft::query()->sole()->body);
    }

    public function test_a_save_on_an_old_version_is_refused_and_the_first_save_stands(): void
    {
        $this->writeDesign();

        $opened = $this->bus()->run(new OpenDocumentCommand('1'))->get();
        $this->bus()->run(new EditDocumentCommand($opened->target(), new TextReplacement('One.', 'Two.')));

        try {
            $this->bus()->run(new EditDocumentCommand($opened->target(), new TextReplacement('One.', 'Three.')));
            $this->fail('A save on an old version was accepted.');
        } catch (DraftConflict) {
            $this->assertStringContainsString('Two.', DocumentDraft::query()->sole()->body);
        }
    }

    public function test_refused_edits_name_their_cause_and_change_nothing(): void
    {
        $this->writeDesign();

        $draft = $this->bus()->run(new OpenDocumentCommand('1'))->get();

        $refusals = [
            [
                new EditDocumentCommand($draft->target(), new TextReplacement('.', '!')),
                TextMatchInvalid::class,
            ],
            [
                new EditDocumentCommand($draft->target(), new SectionEdit('Missing', <<<'TEXT'
                ## Missing
                Text.

                TEXT)),
                SectionMissing::class,
            ],
        ];

        foreach ($refusals as [$command, $refusal]) {
            try {
                $this->bus()->run($command);
                $this->fail('A refused edit was accepted.');
            } catch (TextMatchInvalid|SectionMissing $refused) {
                $this->assertInstanceOf($refusal, $refused);
            }
        }

        $this->assertSame(1, DocumentDraft::query()->sole()->version);
    }

    public function test_an_edit_without_an_open_draft_names_documentation_open(): void
    {
        $this->writeDesign();

        $this->expectException(DraftMissing::class);
        $this->expectExceptionMessage(DraftMissing::forDocument(1)->getMessage());

        $this->bus()->run(
            new EditDocumentCommand(new DraftTarget('1', 'unknown', 1), new TextReplacement('One.', 'Two.')),
        );
    }

    public function test_a_title_over_its_limit_is_refused_and_the_draft_keeps_its_text(): void
    {
        $this->writeDesign();

        $draft = $this->bus()->run(new OpenDocumentCommand('1'))->get();

        $tooLong = new EditDocumentCommand(
            $draft->target(),
            new DetailsChange(str_repeat('a', Document::TITLE_CHARACTER_LIMIT + 1), 'What we build'),
        );

        $this->assertThrows(fn () => $this->bus()->run($tooLong), DraftDetailsInvalid::class);

        $this->assertSame([
            1,
            'Design',
        ], [
            DocumentDraft::query()->sole()->version,
            DocumentDraft::query()->sole()->title,
        ]);
    }

    /**
     * The design document every save in these tests edits, written by user 1.
     */
    private function writeDesign(): void
    {
        $this->journal->actAsUserId(TestId::of(1));
        $this->bus()->run(
            new CreateDocumentCommand('Design', 'What we build', self::BODY, TestProjectFactory::local()->id),
        );
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }
}
