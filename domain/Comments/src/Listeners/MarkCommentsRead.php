<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Comments\Commands\ReadComment\ReadCommentCommand;
use Domain\Comments\Models\Comment;
use Domain\Core\Agents\Events\AgentNoticesShown;

/**
 * Records that an agent read the comments that were put before it.
 */
final readonly class MarkCommentsRead
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Records it for each comment among what the agent was shown; one deleted since then is passed over.
     */
    public function handle(AgentNoticesShown $shown): void
    {
        $commentIds = [];

        foreach ($shown->sources as $source) {
            foreach (RecordReference::findInText($source)->filter(self::isComment(...)) as $reference) {
                $commentIds[] = $reference->id;
            }
        }

        foreach (Comment::query()->whereKey($commentIds)->get() as $comment) {
            $this->commands->dispatch(new ReadCommentCommand($comment->id, $shown->actorId));
        }
    }

    /**
     * Whether the notice was about a comment.
     */
    private static function isComment(RecordReference $reference): bool
    {
        return $reference->isOf(Comment::class);
    }
}
