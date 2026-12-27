<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Commands;

use Domain\Comments\Commands\ReadComment\ReadCommentCommand;
use Domain\Comments\Events\CommentRead;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadCommentCommand::class)]
final class ReadCommentTest extends EngineTestCase
{
    use CommentsOnBookmark;

    public function test_the_first_time_an_agent_reads_a_comment_is_kept(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $comment = $this->commentOf($user, $this->bookmarkOf($agent));

        $this->recordEvents();
        $this->freezeTime();
        $this->dispatch(new ReadCommentCommand($comment->id, $agent->actorId()));

        $readAt = $this->receiptsOf($comment)->sole()->first_read_at->get();

        $this->travel(5)->minutes();
        $this->dispatch(new ReadCommentCommand($comment->id, $agent->actorId()));

        $this->assertSame($readAt, $this->receiptsOf($comment)->sole()->first_read_at->get());
        $this->assertRaised(CommentRead::class);
    }
}
