<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Events\CommentUpdated;
use Domain\Comments\Resources\CommentResource;

#[Tests(UpdateCommentCommand::class)]
final class UpdateCommentTest extends EngineTestCase
{
    public function test_the_parts_given_change(): void
    {
        $comment = $this->comment();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateCommentCommand($this->actor()->getKey(), $comment->id, new UpdateCommentData(text: 'This needs two tests.')));

        $this->assertSame('This needs two tests.', $updated->text);
        $this->assertRaised(CommentUpdated::class);
    }

    private function comment(): CommentResource
    {
        return $this->domain(CommentsDomain::class)->create($this->actor(), new CreateCommentData('This needs a test.', 'task:01JAAAAAAAAAAAAAAAAAAAAAAA'));
    }
}
