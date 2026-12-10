<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Access\Dtos\OwnerAuthority;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActorSetter;
use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandBus;
use App\Records\Contracts\RecordRegistry;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;
use App\Support\RecordReference;
use Domain\Comments\Commands\PostComment\PostCommentCommand;
use Domain\Comments\Contracts\CommentSource;
use Domain\Comments\Data\RecordCommentView;
use Domain\Comments\Data\TextCommentLocation;
use Domain\Comments\Data\TextCommentView;
use Domain\Comments\Dtos\Support\CommentPosition;
use Domain\Comments\Exceptions\AnchorMismatch;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\Text\Dtos\TextRange;
use Domain\Documents\Commands\CloseDocument\CloseDocumentCommand;
use Domain\Documents\Commands\CommentOnDocument\CommentOnDocumentCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Contracts\Documents\DocumentSource;
use Domain\Documents\Dtos\TextReplacement;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A reader comments on a document named by its number or id, as themselves; a document that is not there is refused
 * and keeps no comment.
 */
#[TestsCommand(CommentOnDocumentCommand::class)]
final class CommentOnDocumentTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'documents',
        'document_revisions',
        'comments',
        'number_groups',
        'shell_receipts',
        'agents',
        'document_closes',
        'document_drafts',
        'reports',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'links',
        'text_uploads',
        'text_upload_chunks',
    ];

    private const string THIRD_EXCERPT = 'Third part.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();

        $this->journal->run(new CreateDocumentCommand('Design', 'What we build', <<<'TEXT'
        # Goal
        Ship the editor.

        ## Risks
        None.

        TEXT, TestProjectFactory::local()->id));
    }

    public function test_a_comment_by_number_lands_on_the_document_as_its_author(): void
    {
        $body = 'Looks good.';
        $commentId = $this->journal->run(new CommentOnDocumentCommand('1', $body))->get();

        $comment = Comment::query()->findOrFail($commentId);

        $this->assertSame(
            [Document::linkType(), Document::query()->sole()->id, $body, $this->journal->ownerUser()->id],
            [$comment->target_type, $comment->target_id, $comment->body, $comment->author_id],
        );
    }

    public function test_a_document_that_is_not_there_is_refused_and_keeps_no_comment(): void
    {
        $this->assertThrows(
            fn () => $this->journal->run(new CommentOnDocumentCommand('99', 'Lost.')),
            DocumentMissing::class,
        );

        $comment = Comment::query()->count();
        $this->assertSame(0, $comment);
    }

    public function test_a_user_comments_on_the_whole_document_and_on_an_exact_quote_without_changing_it(): void
    {
        $reply = 'Looks right.';
        $question = 'Which editor?';
        $quote = 'the editor';
        $this->commentOnWhole($reply);
        $this->commentOnText($question, TextRange::quote('1', 2, 2, $quote, 5, 15));

        $items = $this->comments()->list($this->document(), new IdListPage())->comments;

        $this->assertSame([$reply, $question], array_map(fn ($item) => $item->comment->body, $items));

        $this->assertInstanceOf(RecordCommentView::class, $items[0]);
        $this->assertInstanceOf(TextCommentView::class, $items[1]);

        $this->assertSame(['1', $quote], [$items[1]->anchor->versionId, $items[1]->anchor->quote]);

        $this->assertSame('1', $this->documents()->show(1)->revision);
    }

    public function test_section_and_line_comments_reopen_on_their_original_revision_after_a_newer_one(): void
    {
        $this->bus()->run(
            new CreateDocumentCommand(
                'Sections',
                'Three parts',
                <<<'TEXT'
                # One
                First.

                # Two
                Second.

                # Three
                Third part.
                Still third.

                TEXT,
                TestProjectFactory::local()->id,
            ),
        );

        $section = $this->bus()->run(
            new PostCommentCommand(
                $this->documentNumbered(2),
                CommentPosition::inText(TextRange::section('1', 3)),
                'About the third part.',
                (string) Str::uuid(),
            ),
        )->get()->id;

        $lines = $this->bus()->run(
            new PostCommentCommand(
                $this->documentNumbered(2),
                CommentPosition::inText(TextRange::lines('1', 2, 5)),
                'About these lines.',
                (string) Str::uuid(),
            ),
        )->get()->id;

        $draft = $this->bus()->run(new OpenDocumentCommand('2'))->get();

        $draft = $this->bus()->run(
            new EditDocumentCommand(
                $draft->target(),
                new TextReplacement(self::THIRD_EXCERPT, 'A rewritten third part.'),
            ),
        )->get();

        $this->bus()->run(new CloseDocumentCommand($draft->target()));

        $sectionLocation = $this->comments()->location($this->documentNumbered(2), $section);
        $linesLocation = $this->comments()->location($this->documentNumbered(2), $lines);

        $this->assertInstanceOf(TextCommentLocation::class, $sectionLocation);

        $this->assertSame(
            ['1', 3, 7, 10],
            [
                $sectionLocation->anchor->versionId,
                $sectionLocation->anchor->sectionNumber,
                $sectionLocation->piece->firstLine,
                $sectionLocation->piece->lastLine,
            ],
        );

        $this->assertStringContainsString(self::THIRD_EXCERPT, $sectionLocation->piece->text);
        $this->assertInstanceOf(TextCommentLocation::class, $linesLocation);

        $this->assertSame([2, 5], [$linesLocation->piece->firstLine, $linesLocation->piece->lastLine]);
    }

    public function test_a_quote_that_is_not_the_revision_text_is_refused_and_nothing_is_stored(): void
    {
        $this->expectException(AnchorMismatch::class);

        try {
            $this->commentOnText('Hm.', TextRange::quote('1', 2, 2, 'the plan', 5, 13));
        } finally {
            $this->assertSame([], $this->comments()->list($this->document(), new IdListPage())->comments);
        }
    }

    public function test_an_agent_comments_as_itself(): void
    {
        $agent = $this->journal->idleAgent('Commenter', 'read-only-subagent')->agentCalled('Commenter');
        $this->journal->actAsAgentIds($agent->id, TestId::of(9));

        $this->commentOnWhole('From an agent.');

        $this->app->make(CurrentActorSetter::class)->set(
            ActorReference::forUser(TestId::of(1)),
            new OwnerAuthority('test'),
        );

        $comment = $this->comments()->list($this->document(), new IdListPage())->comments[0]->comment;

        $this->assertSame([Agent::storedType(), $agent->id], [$comment->authorType, $comment->authorId]);
    }

    public function test_a_comment_with_a_script_shows_as_text(): void
    {
        $this->commentOnWhole('<script>alert(1)</script>');

        $this->assertStringNotContainsString(
            '<script>',
            $this->comments()->list($this->document(), new IdListPage())->comments[0]->comment->bodyHtml,
        );
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }

    private function documents(): DocumentSource
    {
        return $this->app->make(DocumentSource::class);
    }

    private function document(): RecordIdentity
    {
        return $this->documentNumbered(1);
    }

    private function comments(): CommentSource
    {
        return $this->app->make(CommentSource::class);
    }

    private function documentNumbered(int $number): RecordIdentity
    {
        return $this->app->make(RecordRegistry::class)->identify(RecordReference::of('doc', $number));
    }

    private function commentOnWhole(string $body): void
    {
        $this->bus()->run(
            new PostCommentCommand($this->document(), CommentPosition::wholeRecord(), $body, (string) Str::uuid()),
        );
    }

    private function commentOnText(string $body, TextRange $range): void
    {
        $key = (string) Str::uuid();
        $this->bus()->run(new PostCommentCommand($this->document(), CommentPosition::inText($range), $body, $key));
    }
}
