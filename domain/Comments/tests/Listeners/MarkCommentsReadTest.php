<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Listeners;

use Domain\Comments\Listeners\MarkCommentsRead;
use Domain\Comments\Models\CommentReceipt;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Events\AgentNoticesShown;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkCommentsRead::class)]
final class MarkCommentsReadTest extends EngineTestCase
{
    use CommentsOnBookmark;

    public function test_an_agent_that_was_shown_a_notice_of_a_comment_read_it(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $record = $this->bookmarkOf($agent);
        [$shown, $other] = [$this->commentOf($user, $record), $this->commentOf($user, $record)];
        $sources = ["comment:{$shown->id}", $record];

        $this->app->make(MarkCommentsRead::class)->handle(new AgentNoticesShown($agent->actorId(), $sources));

        $this->assertTrue($this->isRead($shown));
        $this->assertFalse($this->isRead($other));
    }

    private function isRead(CommentResource $comment): bool
    {
        return $this->receiptsOf($comment)->contains(
            static fn (CommentReceipt $receipt): bool => $receipt->first_read_at->isDefined(),
        );
    }
}
