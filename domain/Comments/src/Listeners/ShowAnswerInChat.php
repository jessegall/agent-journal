<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Comments\Events\CommentCreated;
use Domain\Comments\Models\Comment;
use Domain\Core\Agents\InboxSubject;

/**
 * Shows an answer to a comment in the chat the agent works in while it gives that answer, on the one card of its talk.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ShowAnswerInChat
{
    public function __construct(private CurrentRun $run, private ChatApi $chats) {}

    /**
     * Writes the place of the answer in the chat; a comment that answers no other shows nowhere.
     */
    public function handle(CommentCreated $created): void
    {
        foreach ($created->parentCommentId as $startId) {
            $talk = RecordReference::to(Comment::class, $startId);

            foreach ($this->run->subject()->flatMap(InboxSubject::inboxIdOf(...)) as $inboxId) {
                $this->chats->markRecord($inboxId, $talk);
            }
        }
    }
}
