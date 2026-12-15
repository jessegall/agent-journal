<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\CommentsApi;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Events\CommentUpdated;
use Domain\Comments\Resources\CommentResource;

#[CommandTest(UpdateCommentCommand::class)]
final class UpdateCommentTest extends EngineTestCase
{
    private const string SAMPLE_CURRENT_NEEDS_TWO = 'This needs two tests.';

    public function test_the_segments_given_change(): void
    {
        $comment = $this->comment();

        $this->recordEvents();

        $updated = $this->dispatch(new UpdateCommentCommand($comment->id, UpdateCommentData::from(['text' => self::SAMPLE_CURRENT_NEEDS_TWO])));

        $this->assertSame(self::SAMPLE_CURRENT_NEEDS_TWO, $updated->text);
        $this->assertRaised(CommentUpdated::class);
    }

    private function comment(): CommentResource
    {
        $this->actor();

        return $this->domain(CommentsApi::class)->create(CreateCommentData::from([
            'text' => 'This needs a test.',
            'record' => 'task:01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]));
    }
}
