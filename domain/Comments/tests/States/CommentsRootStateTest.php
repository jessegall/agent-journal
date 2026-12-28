<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Commands\ResolveComment\ResolveCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Events\CommentTold;
use Domain\Comments\Resources\CommentResource;
use Domain\Comments\States\CommentsRootState;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CommentsRootState::class)]
final class CommentsRootStateTest extends EngineTestCase
{
    use CommentsOnBookmark;

    private Actor $user;

    private Actor $agent;

    private CommentResource $comment;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);

        $this->user = $this->actor();
        $this->agent = $this->agentActor();
        $this->comment = $this->commentOf($this->user, $this->bookmarkOf($this->user));
    }

    public function test_an_agent_is_asked_to_answer_an_open_comment(): void
    {
        $this->assertStringContainsString("comment:{$this->comment->id}", $this->shownOnceTold());
    }

    public function test_another_agent_is_not_asked(): void
    {
        $told = new CommentTold(
            $this->comment->id,
            $this->comment->number,
            $this->comment->record,
            $this->agentActor()->actorId(),
            $this->user->actorId(),
        );

        $this->dispatch(new ListenEventCommand($this->agent->actorId(), $told));

        $this->assertTrue($this->toolRequestOf($this->agent)->context->isEmpty());
    }

    public function test_a_talk_that_is_dealt_with_meanwhile_asks_nothing(): void
    {
        $this->dispatch(new ResolveCommentCommand($this->comment->id));

        $this->assertSame('', $this->shownOnceTold());
    }

    public function test_a_comment_deleted_meanwhile_asks_nothing(): void
    {
        $this->dispatch(new DeleteCommentCommand($this->comment->id));

        $this->assertSame('', $this->shownOnceTold());
    }

    public function test_a_comment_another_agent_answered_meanwhile_asks_nothing(): void
    {
        $this->reply($this->agentActor());

        $this->assertSame('', $this->shownOnceTold());
    }

    public function test_a_comment_its_writer_added_to_is_still_asked_about(): void
    {
        $this->reply($this->user);

        $this->assertStringContainsString("comment:{$this->comment->id}", $this->shownOnceTold());
    }

    /**
     * What the agent is shown at its next tool once it was told of the comment.
     */
    private function shownOnceTold(): string
    {
        $told = new CommentTold(
            $this->comment->id,
            $this->comment->number,
            $this->comment->record,
            $this->agent->actorId(),
            $this->user->actorId(),
        );

        $this->dispatch(new ListenEventCommand($this->agent->actorId(), $told));

        return $this->toolRequestOf($this->agent)->context->getOrElse('');
    }

    /**
     * Writes an answer to the comment as the actor.
     */
    private function reply(Actor $writer): void
    {
        $data = CreateCommentData::new('Done.', $this->comment->record);
        $command = new CreateCommentCommand($data, new Some($this->comment->id));

        $this->asActor($writer, fn (): CommentResource => $this->dispatch($command));
    }
}
