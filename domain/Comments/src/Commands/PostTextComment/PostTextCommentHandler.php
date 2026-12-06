<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\PostTextComment;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use Domain\Comments\Commands\Support\CommentCommandHandler;
use Domain\Comments\Commands\WriteComment\WriteCommentCommand;
use Domain\Comments\Dtos\CommentPlace;
use Generator;

/**
 * Posts a comment about a place in a record's text.
 */
#[Atomic]
final readonly class PostTextCommentHandler extends CommentCommandHandler
{
    /**
     * @return Generator<int, WriteCommentCommand, mixed, string>
     */
    public function handle(PostTextCommentCommand $command): Generator
    {
        return yield from Child::result(new WriteCommentCommand(
            $command->target,
            $command->body,
            CommentPlace::inText($command->range),
            $command->submissionKey,
        ));
    }
}
