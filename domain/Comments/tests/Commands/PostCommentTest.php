<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdListPage;
use Domain\Comments\Commands\PostComment\PostCommentCommand;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Contracts\CommentSource;
use Domain\Comments\Data\RecordCommentLocation;
use Domain\Comments\Data\RecordCommentView;
use Domain\Comments\Dtos\Support\CommentPosition;
use Domain\Comments\Exceptions\AnchorMismatch;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\Exceptions\SubmissionKeyConflict;
use Domain\Comments\Support\Text\Dtos\TextRange;
use Domain\Comments\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\InstallsNotesModule;
use Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain;
use Tests\Fixtures\Modules\Notes\Models\Note;
use Tests\Fixtures\Modules\Notes\Models\NotePage;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;

/**
 * A reader comments on a whole record: the comment keeps its body and author on that record, the same submission
 * sent again is the same comment while another body under its key is a conflict, and a record that is not there takes
 * no comment.
 */
#[TestsCommand(PostCommentCommand::class)]
final class PostCommentTest extends TestCase
{
    use CommitsHookRecords;
    use InstallsNotesModule;

    private const string QUESTION = 'Is this still open?';

    private const array TABLES = [
        'comment_anchors',
        'comments',
        'users',
        'agents',
        'agent_sessions',
        'inboxes',
        'inbox_members',
        'number_groups',
        'shell_receipts',
    ];

    private const string FIRST_ABSTRACT = 'Comment 1.';

    private const string NOTE_LABEL = 'note %d';

    private const string WIRE_TEXT = 'Over the wire.';

    private RecordIdentity $note;

    /**
     * Comments, and what the notes module these tests install requires.
     */
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(
            ...DomainBoot::withRequirements(CommentsDomain::class, DispatchFixtureDomain::class),
            ...DomainBoot::requiredBy(NotesDomain::class),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createNotesTables();
        $this->installNotesModule();
        $this->journal->agent('Writer', 'read-only-subagent')->owner();
        $note = new Note(['text' => 'Check the lock order']);
        $note->saveFor($this->journal->agentCalled('Writer')->id);
        $this->note = new RecordIdentity(Note::linkType(), $note->id);
    }

    protected function tearDown(): void
    {
        $this->dropNotesTables();

        parent::tearDown();
    }

    public function test_a_comment_on_the_whole_record_keeps_its_body_and_author(): void
    {
        $commentId = $this->journal->run(
            new PostCommentCommand($this->note, CommentPosition::wholeRecord(), self::QUESTION, (string) Str::uuid()),
        )->get()->id;

        $comment = Comment::query()->findOrFail($commentId);
        $this->assertSame(self::QUESTION, $comment->body);
        $this->assertSame(ActorReference::of($this->journal->ownerUser())->id, $comment->author_id);
        $this->assertSame($this->note->id, $comment->target_id);
    }

    public function test_the_same_submission_is_one_comment_and_another_body_under_its_key_is_a_conflict(): void
    {
        $key = (string) Str::uuid();
        $first = $this->journal->run(
            new PostCommentCommand($this->note, CommentPosition::wholeRecord(), self::QUESTION, $key),
        )->get()->id;
        $again = $this->journal->run(
            new PostCommentCommand($this->note, CommentPosition::wholeRecord(), self::QUESTION, $key),
        )->get()->id;

        $this->assertSame($first, $again);

        $this->assertThrows(
            fn () => $this->journal->run(
                new PostCommentCommand($this->note, CommentPosition::wholeRecord(), 'Another question.', $key),
            ),
            SubmissionKeyConflict::class,
        );

        $comment = Comment::query()->count();
        $this->assertSame(1, $comment);
    }

    public function test_a_quote_that_is_not_the_text_is_refused(): void
    {
        $page = NotePage::written("# Plan\nShip the editor.\n");
        $target = new RecordIdentity(NotePage::linkType(), $page->id);
        $quote = TextRange::quote('1', 2, 2, 'the plan', 5, 13);
        $command = new PostCommentCommand($target, CommentPosition::inText($quote), 'About nothing.', 'quote-1');

        $this->assertThrows(fn () => $this->journal->run($command), AnchorMismatch::class);
        $this->assertSame(0, Comment::query()->count());
    }

    public function test_a_record_that_is_not_there_takes_no_comment(): void
    {
        $missing = new RecordIdentity(Note::linkType(), (string) Str::ulid());

        $this->assertThrows(
            fn () => $this->journal->run(
                new PostCommentCommand($missing, CommentPosition::wholeRecord(), self::QUESTION, (string) Str::uuid()),
            ),
            RecordUnavailable::class,
        );

        $comment = Comment::query()->count();
        $this->assertSame(0, $comment);
    }

    public function test_a_comment_on_the_whole_note_is_listed_and_leads_to_the_note(): void
    {
        $commentId = $this->app->make(CommandBus::class)->run(
            new PostCommentCommand(
                $this->target(),
                CommentPosition::wholeRecord(),
                self::QUESTION,
                (string) Str::uuid(),
            ),
        )->get()->id;

        $items = $this->app->make(CommentSource::class)->list($this->target(), new IdListPage())->comments;
        $location = $this->app->make(CommentSource::class)->location($this->target(), $commentId);

        $this->assertInstanceOf(RecordCommentView::class, $items[0]);
        $this->assertSame(self::QUESTION, $items[0]->comment->body);
        $this->assertSame($this->journal->ownerUser()->name, $items[0]->comment->authorLabel);
        $this->assertInstanceOf(RecordCommentLocation::class, $location);
        $this->assertSame(sprintf(self::NOTE_LABEL, $this->noteNumber()), $location->target->label);
    }

    public function test_comment_cards_come_in_one_batch_and_hide_comments_on_unreadable_records(): void
    {
        $ids = array_map(
            fn (int $index) => $this->app->make(CommandBus::class)->run(
                new PostCommentCommand(
                    $this->target(),
                    CommentPosition::wholeRecord(),
                    "Comment {$index}.",
                    (string) Str::uuid(),
                ),
            )->get()->id,
            range(1, 3),
        );

        $wanted = [
            ...array_map(fn (string $id) => new RecordIdentity(Comment::linkType(), $id), $ids),
            new RecordIdentity(Comment::linkType(), strtolower((string) Str::ulid())),
        ];

        DB::enableQueryLog();
        $cards = $this->app->make(RecordRegistry::class)->visibleCards($wanted);
        $queries = count(DB::getQueryLog());

        $expected = array_fill(0, 3, "comment on note {$this->noteNumber()}");
        $actual = array_map(fn ($card) => $card->label, $cards);
        $this->assertSame(
            $expected,
            $actual,
        );

        $this->assertSame(self::FIRST_ABSTRACT, $cards[0]->abstract);
        $this->assertLessThanOrEqual(4, $queries);
    }

    private function target(): RecordIdentity
    {
        return new RecordIdentity(Note::linkType(), $this->note->id);
    }

    private function noteNumber(): int
    {
        return Note::query()->withoutGlobalScopes()->findOrFail($this->note->id)->number;
    }
}
