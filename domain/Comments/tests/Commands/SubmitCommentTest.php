<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Actors\ActorReference;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
use Domain\Comments\Commands\SubmitComment\SubmitCommentCommand;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Dtos\Support\CommentPosition;
use Domain\Comments\Resolvers\CommentResolver;
use Domain\Comments\Support\Exceptions\SubmissionKeyConflict;
use Domain\Comments\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain;
use Tests\Fixtures\Modules\Notes\Models\Note;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\InstallsNotesModule;

/**
 * A comment is submitted on a record: it keeps its body and author, the same submission again is the same comment
 * while another body under its key is a conflict, and a record that is not there takes no comment.
 */
#[TestsCommand(SubmitCommentCommand::class)]
final class SubmitCommentTest extends TestCase
{
    use CommitsHookRecords;
    use InstallsNotesModule;

    private const string QUESTION = 'Is this still open?';

    private const string OTHER_QUESTION = 'Is this done?';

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

    private RecordIdentity $note;

    /**
     * Comments, and what the notes module these tests install requires.
     */
    protected static function bootedDomains(): array
    {
        return [
            ...DomainBoot::withRequirements(CommentsDomain::class, DispatchFixtureDomain::class),
            ...DomainBoot::requiredBy(NotesDomain::class),
        ];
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

    public function test_a_comment_keeps_its_body_and_author_on_its_record(): void
    {
        $commentId = $this->journal->run($this->submission($this->note, self::QUESTION, (string) Str::uuid()))->get()->id;

        $comment = CommentResolver::one($commentId)->resolve();
        $this->assertSame(self::QUESTION, $comment->body);
        $this->assertSame(ActorReference::of($this->journal->ownerUser())->id, $comment->author_id);
        $this->assertSame($this->note->id, $comment->target_id);
    }

    public function test_the_same_submission_is_one_comment_and_another_body_under_its_key_is_a_conflict(): void
    {
        $key = (string) Str::uuid();
        $first = $this->journal->run($this->submission($this->note, self::QUESTION, $key))->get()->id;
        $again = $this->journal->run($this->submission($this->note, self::QUESTION, $key))->get()->id;

        $this->assertSame($first, $again);
        $this->assertThrows(
            fn () => $this->journal->run($this->submission($this->note, self::OTHER_QUESTION, $key)),
            SubmissionKeyConflict::class,
        );
    }

    public function test_a_record_that_is_not_there_takes_no_comment(): void
    {
        $missing = new RecordIdentity(Note::linkType(), (string) Str::ulid());

        $this->assertThrows(
            fn () => $this->journal->run($this->submission($missing, self::QUESTION, (string) Str::uuid())),
            RecordUnavailable::class,
        );
    }

    private function submission(RecordIdentity $target, string $body, string $key): SubmitCommentCommand
    {
        return new SubmitCommentCommand($target, CommentPosition::wholeRecord(), $body, $key);
    }
}
