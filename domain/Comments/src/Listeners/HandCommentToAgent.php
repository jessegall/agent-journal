<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Actors\Contracts\ActorNameReader;
use Domain\Comments\Dto\CommentNotice;
use Domain\Comments\Events\CommentTold;
use Domain\Comments\Models\Comment;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Puts a comment before an agent as a notice, also when the agent is idle.
 */
final readonly class HandCommentToAgent
{
    public function __construct(private AgentsApi $agents, private ActorNameReader $names) {}

    /**
     * Gives it to the agent at its next step, and starts the agent when it does nothing.
     */
    public function handle(CommentTold $told): void
    {
        foreach (Comment::findById($told->commentId) as $comment) {
            $writerName = $this->names->nameOf($comment->actor_id);

            $this->agents->startWith(CommentNotice::of($told->actorId, $comment, $writerName));
        }
    }
}
