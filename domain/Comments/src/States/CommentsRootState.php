<?php

declare(strict_types=1);

namespace Domain\Comments\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use Domain\Comments\Dto\CommentNotice;
use Domain\Comments\Events\CommentTold;
use Domain\Comments\Jobs\HandCommentToAgent;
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
    ) {}

    /**
     * Delivers the comment with the request to answer it, unless it is gone, its talk is dealt with or another answered
     * it meanwhile.
     *
     * @param  CommentTold  $event
     * @return Generator<mixed, HandCommentToAgent>
     */
    #[ForActor('actorId')]
    public function onCommentTold(CommentTold $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        foreach (Comment::findById($event->commentId)->filter(CommentTalks::awaitsAnswer(...)) as $comment) {
            $writerName = $this->names->nameOf($comment->actor_id);
            $subagentName = $this->audience->subagentOn(RecordReference::fromText($comment->record), $this->actorId);

            yield new HandCommentToAgent(CommentNotice::of($this->actorId, $comment, $writerName, $subagentName));
        }
    }
}
