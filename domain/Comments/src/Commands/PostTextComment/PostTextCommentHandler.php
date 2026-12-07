<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\PostTextComment;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use Domain\Comments\Commands\SubmitComment\SubmitCommentCommand;
use Domain\Comments\Commands\Support\CommentCommandHandler;
use Domain\Comments\Dtos\Support\CommentPosition;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Generator;

/**
 * Posts a comment about a place in a record's text.
 */
#[Atomic]
final readonly class PostTextCommentHandler extends CommentCommandHandler
{
    /**
     * @return Generator<int, SubmitCommentCommand, mixed, Comment>
     */
    public function handle(PostTextCommentCommand $command): Generator
    {
        $position = CommentPosition::inText($command->range);

        $comment = yield from Child::result(new SubmitCommentCommand(
            $command->target,
            body: $command->body,
            position: $position,
            submissionKey: $command->submissionKey,
        ));

        return CommentResolver::one($comment->id)->resolve();
    }
}
