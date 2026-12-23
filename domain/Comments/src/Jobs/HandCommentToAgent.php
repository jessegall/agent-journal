<?php

declare(strict_types=1);

namespace Domain\Comments\Jobs;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Bus\Contracts\Job;
use Domain\Comments\Dto\CommentNotice;
use Domain\Comments\Models\Comment;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Puts a comment before an agent as a notice, also when the agent is idle.
 */
final readonly class HandCommentToAgent implements Job
{
    public function __construct(public string $commentId, public string $actorId) {}

    /**
     * Gives it to the agent at its next step, and starts the agent when it does nothing.
     */
    public function handle(AgentsApi $agents, ActorNameReader $names): void
    {
        foreach (Comment::findById($this->commentId) as $comment) {
            $writerName = $names->nameOf($comment->actor_id);

            $notice = CommentNotice::of($this->actorId, $comment, $writerName);

            $agents->startWith($notice);
        }
    }
}
