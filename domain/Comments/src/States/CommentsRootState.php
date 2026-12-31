<?php

declare(strict_types=1);

namespace Domain\Comments\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\StateBuilder;
use App\Engine\States\WakeLine;
use Domain\Comments\Dto\CommentNotice;
use Domain\Comments\Events\CommentTold;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\CommentAudienceReader;
use Domain\Comments\Support\CommentTalks;
use Domain\Core\Agents\AgentActorType;
use Generator;

/**
 * Asks an agent to answer a comment it is told of, while an answer is still due.
 */
#[State(AgentActorType::class, 'comments.root', isRoot: true)]
final class CommentsRootState extends ActorState
{
    public function __construct(
        private readonly ActorNameReader $names,
        private readonly CommentAudienceReader $audience,
        private readonly StateBuilder $states,
    ) {}

    /**
     * Delivers the comment with the request to answer it, which the agent then keeps until that is done, unless it is
     * gone, its talk is dealt with or another answered it meanwhile.
     *
     * @param  CommentTold  $event
     * @return Generator<mixed, ActorState|WakeLine>
     */
    #[ForActor('actorId')]
    public function onCommentTold(CommentTold $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        foreach (Comment::findById($event->commentId)->filter(CommentTalks::awaitsAnswer(...)) as $comment) {
            yield $this->states->build(AnswerCommentsState::class, ['waitingIds' => [$comment->id]], $this->actorId);

            $writerName = $this->names->nameOf($comment->actor_id);
            $childName = $this->audience->childFor($comment->asResource(), $this->actorId);

            $notice = CommentNotice::of($this->actorId, $comment, $writerName, $childName);

            yield new WakeLine(
                $notice->source(),
                $notice->text(),
                $notice->messageInboxId(),
                $notice->messageVersion(),
                new Some($comment->actor_id),
            );
        }
    }
}
