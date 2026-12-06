<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\PostComment;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use Domain\Comments\Commands\Support\CommentCommandHandler;
use Domain\Comments\Commands\WriteComment\WriteCommentCommand;
use Domain\Comments\Dtos\CommentPlace;
use Generator;

/**
 * Posts a comment about a whole record.
 */
#[Atomic]
final readonly class PostCommentHandler extends CommentCommandHandler
{
    /**
     * @return Generator<int, WriteCommentCommand, mixed, string>
     */
    public function handle(PostCommentCommand $command): Generator
    {
        return yield from Child::result(new WriteCommentCommand(
            $command->target,
            $command->body,
            CommentPlace::wholeRecord(),
            $command->submissionKey,
        ));
    }
}
