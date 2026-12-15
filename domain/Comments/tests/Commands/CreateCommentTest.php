<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Events\CommentCreated;
use Domain\Comments\Exceptions\CommentRefused;
use Illuminate\Validation\ValidationException;
use PhpOption\None;
use PhpOption\Some;

#[CommandTest(CreateCommentCommand::class)]
final class CreateCommentTest extends EngineTestCase
{
    private const string SAMPLE_CURRENT_NEEDS_A = 'This needs a test.';

    public function test_a_comment_gets_the_next_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateCommentCommand(CreateCommentData::from([
            'text' => self::SAMPLE_CURRENT_NEEDS_A,
            'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]), None::create()));

        $second = $this->dispatch(new CreateCommentCommand(CreateCommentData::from([
            'text' => self::SAMPLE_CURRENT_NEEDS_A,
            'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]), None::create()));

        $this->assertSame(self::SAMPLE_CURRENT_NEEDS_A, $first->text);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(CommentCreated::class, fn (CommentCreated $event) => $event->number === $second->number);
    }

    public function test_a_comment_on_a_comment_is_refused(): void
    {
        $this->actor();

        $command = new CreateCommentCommand(CreateCommentData::from([
            'text' => self::SAMPLE_CURRENT_NEEDS_A,
            'record' => 'comment:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]), None::create());

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
    }

    public function test_a_reply_on_another_record_than_its_parent_is_refused(): void
    {
        $this->actor();

        $parent = $this->dispatch(new CreateCommentCommand(CreateCommentData::from([
            'text' => self::SAMPLE_CURRENT_NEEDS_A,
            'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]), None::create()));

        $stale = new CreateCommentCommand(CreateCommentData::from([
            'text' => self::SAMPLE_CURRENT_NEEDS_A,
            'record' => 'task:01JBBBBBBBBBBBBBBBBBBBBBBB',
        ]), new Some($parent->id));

        $this->assertThrows(fn () => $this->dispatch($stale), CommentRefused::class);
        $this->assertDatabaseCount('comments', 1);
    }

    public function test_a_blank_text_is_refused(): void
    {
        $this->actor();

        $command = new CreateCommentCommand(CreateCommentData::from([
            'text' => '  ',
            'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]), None::create());

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('comments', 0);
    }
}
