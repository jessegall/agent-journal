<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\PostComment;

use Domain\Comments\Models\Comment;
use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use Domain\Comments\Commands\SubmitComment\SubmitCommentCommand;
use Domain\Comments\Commands\Support\CommentCommandHandler;
use Domain\Comments\Dtos\Support\CommentPosition;
use Domain\Comments\Resolvers\CommentResolver;
use Generator;

/**
 * Posts a comment about a whole record.
 */
#[Atomic]
final readonly class PostCommentHandler extends CommentCommandHandler
{
    /**
     * @return Generator<int, SubmitCommentCommand, mixed, Comment>
     */
    public function handle(PostCommentCommand $command): Generator
    {
        $comment = yield from Child::result(new SubmitCommentCommand(
            $command->target,
            body: $command->body,
            position: CommentPosition::wholeRecord(),
            submissionKey: $command->submissionKey,
        ));

        return CommentResolver::one($comment->id)->resolve();
    }
}
